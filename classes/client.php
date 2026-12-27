<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

namespace tool_mooload;

// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * Minimal client for the MooLoad front end web services.
 *
 * @package    tool_mooload
 * @copyright  2026 Valery Fremaux
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class client {
    /** @var string The web service function giving the engine status. */
    const WSFUNCTION_ENGINE_STATUS = 'app_mooload_get_engine_status';

    /** @var string The web service function giving the jobs of the token owner. */
    const WSFUNCTION_MY_JOBS = 'app_mooload_get_my_jobs';

    /** @var string The web service function giving a one time login url on the account of the site owner. */
    const WSFUNCTION_SITE_LOGIN_URL = 'app_mooload_get_site_login_url';

    /** @var string Path of the REST entry point, relative to the front URL. */
    const REST_PATH = '/webservice/rest/server.php';

    /**
     * Is the plugin configured enough to query the front end ?
     * @return bool
     */
    public static function is_configured(): bool {
        $config = get_config('tool_mooload');
        return !empty($config->frontendurl) && !empty($config->token);
    }

    /**
     * Calls the app_mooload_get_engine_status web service and returns the decoded response.
     *
     * @return \stdClass the decoded response, structured as app_mooload_get_engine_status.response.schema.json
     * @throws \moodle_exception on configuration, transport or protocol error.
     */
    public static function get_engine_status(): \stdClass {
        $response = self::call_ws(self::WSFUNCTION_ENGINE_STATUS);
        self::check_required($response, ['timestamp', 'engine', 'injectorsummary', 'injectors']);
        return $response;
    }

    /**
     * Calls the app_mooload_get_my_jobs web service and returns the decoded response.
     *
     * @return \stdClass the decoded response, structured as app_mooload_get_my_jobs.response.schema.json
     * @throws \moodle_exception on configuration, transport or protocol error.
     */
    public static function get_my_jobs(): \stdClass {
        global $CFG;
        // The front end selects the jobs of the target site matching this wwwroot.
        $response = self::call_ws(self::WSFUNCTION_MY_JOBS, ['wwwroot' => $CFG->wwwroot]);
        self::check_required($response, ['wwwroot', 'sitenames', 'campains', 'tests', 'mixes', 'scheduledjobs']);
        return $response;
    }

    /**
     * Calls the app_mooload_get_site_login_url web service : a one time, short lived ticket that logs in
     * the MooLoad front end with the account of the owner of the site registered with this wwwroot.
     * The returned loginurl is built on the front end url setting of this plugin.
     *
     * @return \stdClass loginurl, ticket, sitename, ownerfullname, expires
     * @throws \moodle_exception on configuration, transport or protocol error.
     */
    public static function get_site_login_url(): \stdClass {
        global $CFG;

        $response = self::call_ws(self::WSFUNCTION_SITE_LOGIN_URL, ['wwwroot' => $CFG->wwwroot]);

        /*
         * The ticket comes from the front end, but the browser url is built on the front end url of the settings :
         * the url computed by the front end may carry another host than the one the browser must use.
         */
        $ticket = (string)($response->ticket ?? '');
        if ($ticket === '' && !empty($response->loginurl)) {
            // Front ends not yet returning the ticket alone.
            parse_str((string)parse_url((string)$response->loginurl, PHP_URL_QUERY), $query);
            $ticket = (string)($query['ticket'] ?? '');
        }
        if (!preg_match('~^[A-Za-z0-9_.+/=-]+$~', $ticket)) {
            throw new \moodle_exception('invalidresponse', 'tool_mooload', '', null, 'No usable login ticket in the response.');
        }

        $loginpath = (string)($response->loginpath ?? '/login/index.php');
        if (!preg_match('~^/[A-Za-z0-9_./-]*$~', $loginpath) || strpos($loginpath, '//') !== false) {
            $loginpath = '/login/index.php';
        }

        $frontendurl = rtrim((string)get_config('tool_mooload', 'frontendurl'), '/');
        $response->loginurl = $frontendurl.$loginpath.'?ticket='.rawurlencode($ticket);

        return $response;
    }

    /**
     * Checks a decoded response holds the required properties.
     * @param \stdClass $response
     * @param array $required property names
     * @throws \moodle_exception
     */
    protected static function check_required(\stdClass $response, array $required): void {
        $missing = [];
        foreach ($required as $name) {
            if (!isset($response->$name)) {
                $missing[] = $name;
            }
        }
        if ($missing) {
            $received = implode(', ', array_keys(get_object_vars($response)));
            throw new \moodle_exception(
                'invalidresponse',
                'tool_mooload',
                '',
                null,
                'Missing properties in the response: '.implode(', ', $missing).'. Received properties: '.$received
            );
        }
    }

    /**
     * Builds the curl options for the optional HTTP authentication protecting the front end
     * (e.g. a preproduction behind a .htpasswd). Nothing is added when no HTTP user is set.
     * User and password are passed separately so that the password may contain a colon.
     *
     * @param \stdClass $config the plugin configuration
     * @return array curl options
     */
    protected static function get_httpauth_options(\stdClass $config): array {
        $user = trim((string)($config->httpauthuser ?? ''));
        if ($user === '') {
            return [];
        }
        $methods = [
            'basic' => CURLAUTH_BASIC,
            'digest' => CURLAUTH_DIGEST,
            'any' => CURLAUTH_ANY,
        ];
        $method = $config->httpauthmethod ?? 'basic';
        return [
            'CURLOPT_HTTPAUTH' => $methods[$method] ?? CURLAUTH_BASIC,
            'CURLOPT_USERNAME' => $user,
            'CURLOPT_PASSWORD' => (string)($config->httpauthpassword ?? ''),
        ];
    }

    /**
     * Traces the outgoing request with local_advancedperfs debug_trace(), when available.
     * Secrets (token, HTTP password) are masked.
     *
     * @param string $url
     * @param array $params POST parameters
     * @param array $options curl options
     */
    protected static function trace_request(string $url, array $params, array $options): void {
        $params['wstoken'] = self::mask($params['wstoken'] ?? '');
        if (isset($options['CURLOPT_PASSWORD'])) {
            $options['CURLOPT_PASSWORD'] = self::mask($options['CURLOPT_PASSWORD']);
        }
        $out = "tool_mooload: POST {$url}\n";
        $out .= "Params: ".self::dump($params)."\n";
        $out .= "Curl options: ".self::dump($options)."\n";
        debug_trace($out, TRACE_DEBUG);
    }

    /**
     * Traces the answer of the front end with local_advancedperfs debug_trace(), when available.
     *
     * @param \curl $curl the curl wrapper after the call
     * @param string $raw the raw response body
     * @param string $wsfunction the called function
     */
    protected static function trace_response(\curl $curl, string $raw, string $wsfunction): void {
        $info = $curl->get_info();
        $sentheaders = (string)($info['request_header'] ?? '');
        $sentheaders = preg_replace('/^(Authorization:\s*\S+)\s+.*$/mi', '$1 ***', $sentheaders);
        unset($info['request_header']);

        $out = "tool_mooload: answer\n";
        $out .= "Curl errno: ".$curl->get_errno().' '.($curl->error ?? '')."\n";
        $out .= "Request headers sent:\n".$sentheaders."\n";
        $out .= "Curl info: ".self::dump($info)."\n";
        $out .= "Response headers: ".self::dump($curl->get_raw_response())."\n";
        $out .= "Body (".strlen($raw)." bytes, first 4000):\n".self::printable_body($wsfunction, $raw, 4000)."\n";
        debug_trace($out, TRACE_DEBUG);
    }

    /**
     * Start of a response body, for the traces and the debug messages. The answer of the login ticket function holds a
     * credential, in several forms : it is never given.
     *
     * @param string $wsfunction the called function
     * @param string $raw the raw response body
     * @param int $length max number of bytes
     * @return string
     */
    protected static function printable_body(string $wsfunction, string $raw, int $length): string {
        if ($raw === '') {
            return '(empty)';
        }
        if ($wsfunction === self::WSFUNCTION_SITE_LOGIN_URL) {
            return '(not shown : login ticket request)';
        }
        return substr($raw, 0, $length);
    }

    /**
     * Formats a value for the traces, as readable indented JSON (print_r() being forbidden by the Moodle coding style).
     * @param mixed $value
     * @return string
     */
    protected static function dump($value): string {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE;
        return (string)json_encode($value, $flags);
    }

    /**
     * Masks a secret for traces, keeping its first and last characters to identify it.
     * @param string $secret
     * @return string
     */
    protected static function mask(string $secret): string {
        if ($secret === '') {
            return '(empty)';
        }
        if (strlen($secret) <= 8) {
            return str_repeat('*', strlen($secret));
        }
        return substr($secret, 0, 3).str_repeat('*', strlen($secret) - 6).substr($secret, -3);
    }

    /**
     * Decodes the JSON body of a web service answer.
     * Tolerates a UTF-8 BOM and some noise output before the JSON document (PHP notices or debug
     * output printed by the front end), which is reported through debugging().
     *
     * @param string $raw the raw response body
     * @return mixed the decoded response, null when it is not JSON
     */
    protected static function decode_response(string $raw) {
        $body = trim(preg_replace('/^\xEF\xBB\xBF/', '', $raw));
        $response = json_decode($body);
        if ($response !== null || $body === '') {
            return $response;
        }
        // Try to recover a JSON object surrounded by noise.
        $start = strpos($body, '{');
        $end = strrpos($body, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $response = json_decode(substr($body, $start, $end - $start + 1));
            if (is_object($response)) {
                debugging('tool_mooload: the MooLoad front end sent extra output around the JSON response: '
                    .s(\core_text::substr(substr($body, 0, $start), 0, 500)), DEBUG_DEVELOPER);
                return $response;
            }
        }
        return null;
    }

    /**
     * Extracts the message of an XML web service exception envelope
     * (<EXCEPTION><ERRORCODE/><MESSAGE/></EXCEPTION>).
     *
     * @param string $raw the raw response body
     * @return string|null "errorcode: message", or null when the body is not such an envelope.
     */
    protected static function parse_xml_exception(string $raw): ?string {
        if (stripos($raw, '<EXCEPTION') === false) {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string(trim($raw));
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false || strtoupper($xml->getName()) !== 'EXCEPTION') {
            return null;
        }
        $errorcode = trim((string)$xml->ERRORCODE);
        $message = trim((string)$xml->MESSAGE);
        return $errorcode !== '' ? $errorcode.': '.$message : $message;
    }

    /**
     * Builds a technical description of a non decodable answer, given as exception debug info
     * (only displayed in developer debug mode).
     *
     * @param string $wsfunction the called function
     * @param array $info curl info
     * @param string $raw the raw response body
     * @return string
     */
    protected static function describe_raw_response(string $wsfunction, array $info, string $raw): string {
        $parts = [
            'Function: '.$wsfunction,
            'HTTP code: '.($info['http_code'] ?? '?'),
            'Content type: '.($info['content_type'] ?? '?'),
            'Final URL: '.($info['url'] ?? '?'),
            'Redirects: '.($info['redirect_count'] ?? 0),
            'JSON error: '.json_last_error_msg(),
            'Body length: '.strlen($raw),
            'Body start: '.\core_text::substr(trim(strip_tags(self::printable_body($wsfunction, $raw, 4000))), 0, 800),
        ];
        return implode(' | ', $parts);
    }

    /**
     * Calls a web service function of the MooLoad front end.
     * The token is sent in the POST body, never in the URL.
     *
     * @param string $wsfunction the web service function name
     * @param array $functionparams parameters of the web service function
     * @return \stdClass the decoded response
     * @throws \moodle_exception on configuration, transport or protocol error.
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected static function call_ws(string $wsfunction, array $functionparams = []): \stdClass {
        global $CFG;
        require_once($CFG->libdir.'/filelib.php');

        if (!self::is_configured()) {
            throw new \moodle_exception('notconfigured', 'tool_mooload');
        }

        $config = get_config('tool_mooload');
        $timeout = max(1, (int)($config->timeout ?? 10));
        $url = rtrim($config->frontendurl, '/').self::REST_PATH;

        $params = [
            'wstoken' => $config->token,
            'wsfunction' => $wsfunction,
            /*
             * Moogwai front ends name the format parameter moogwaiwsrestformat (moodlewsrestformat is
             * ignored there, the answer then falls back to XML).
             */
            'moogwaiwsrestformat' => 'json',
        ] + $functionparams;
        $options = [
            'CURLOPT_RETURNTRANSFER' => 1,
            'CURLOPT_TIMEOUT' => $timeout,
            'CURLOPT_CONNECTTIMEOUT' => min(5, $timeout),
        ];
        $options += self::get_httpauth_options($config);

        $tracing = function_exists('debug_trace');
        if ($tracing) {
            // Also collect the request headers actually sent (Authorization is masked in the trace).
            $options['CURLINFO_HEADER_OUT'] = true;
            self::trace_request($url, $params, $options);
        }

        $curl = new \curl();
        $raw = $curl->post($url, $params, $options);

        if ($tracing) {
            self::trace_response($curl, (string)$raw, $wsfunction);
        }

        if ($curl->get_errno()) {
            throw new \moodle_exception('requestfailed', 'tool_mooload', '', s($curl->error));
        }
        $info = $curl->get_info();
        $httpcode = (int)($info['http_code'] ?? 0);
        if ($httpcode == 401) {
            // Rejected by the HTTP authentication protecting the front end (before Moodle's web service layer).
            throw new \moodle_exception('httpautherror', 'tool_mooload');
        }
        if ($httpcode >= 400) {
            // A web service error envelope may come with an error status : report it when present.
            $errorresponse = self::decode_response((string)$raw);
            if (is_object($errorresponse) && !empty($errorresponse->exception)) {
                $message = s($errorresponse->message ?? $errorresponse->errorcode ?? $errorresponse->exception);
                throw new \moodle_exception(
                    'wserror',
                    'tool_mooload',
                    '',
                    $message,
                    'HTTP code: '.$httpcode.(isset($errorresponse->debuginfo) ? ' | '.$errorresponse->debuginfo : '')
                );
            }
            throw new \moodle_exception(
                'httperror',
                'tool_mooload',
                '',
                $httpcode,
                self::describe_raw_response($wsfunction, $info, (string)$raw)
            );
        }

        $response = self::decode_response((string)$raw);
        if (!is_object($response)) {
            // An XML answer is the web service error envelope when the JSON format was not honoured.
            $xmlerror = self::parse_xml_exception((string)$raw);
            if ($xmlerror !== null) {
                throw new \moodle_exception('wserror', 'tool_mooload', '', s($xmlerror));
            }
            throw new \moodle_exception(
                'invalidresponse',
                'tool_mooload',
                '',
                null,
                self::describe_raw_response($wsfunction, $info, (string)$raw)
            );
        }
        // Moodle web service error envelope.
        if (!empty($response->exception)) {
            $message = s($response->message ?? $response->errorcode ?? $response->exception);
            throw new \moodle_exception('wserror', 'tool_mooload', '', $message);
        }

        return $response;
    }
}
