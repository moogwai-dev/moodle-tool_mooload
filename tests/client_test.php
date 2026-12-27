<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace tool_mooload;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

/**
 * Tests of the response helpers of the MooLoad front end client.
 *
 * @package    tool_mooload
 * @covers     \tool_mooload\client
 * @copyright  2026 Valery Fremaux <valery.fremaux@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class client_test extends \advanced_testcase {
    /**
     * Calls a protected static method of the client.
     * @param string $name
     * @param array $args
     * @return mixed
     */
    protected static function call(string $name, array $args) {
        $method = new \ReflectionMethod(client::class, $name);
        return $method->invokeArgs(null, $args);
    }

    /**
     * Secrets are masked in the traces : fully when short, keeping both ends otherwise.
     */
    public function test_mask(): void {
        $this->assertSame('(empty)', self::call('mask', ['']));
        $this->assertSame('****', self::call('mask', ['abcd']));
        $this->assertSame('********', self::call('mask', ['abcdefgh']));
        $this->assertSame('abc***ghi', self::call('mask', ['abcdefghi']));
        $this->assertSame('012'.str_repeat('*', 26).'def', self::call('mask', ['0123456789abcdef0123456789abcdef']));
    }

    /**
     * The answer of the login ticket function is never written, whatever its form ; the other answers are cut.
     */
    public function test_printable_body(): void {
        $raw = '{"ticket":"SECRET123","loginurl":"https:\/\/front\/login\/index.php?ticket=SECRET123"}';
        $body = self::call('printable_body', [client::WSFUNCTION_SITE_LOGIN_URL, $raw, 4000]);
        $this->assertStringNotContainsString('SECRET123', $body);
        $debug = self::call('describe_raw_response', [client::WSFUNCTION_SITE_LOGIN_URL, [], $raw]);
        $this->assertStringNotContainsString('SECRET123', $debug);

        $this->assertSame('abc', self::call('printable_body', [client::WSFUNCTION_MY_JOBS, 'abcdef', 3]));
        $this->assertSame('(empty)', self::call('printable_body', [client::WSFUNCTION_MY_JOBS, '', 3]));
    }

    /**
     * Clean JSON answers are decoded, with or without a BOM.
     */
    public function test_decode_response_clean(): void {
        $response = self::call('decode_response', ['{"status":"running","count":2}']);
        $this->assertIsObject($response);
        $this->assertSame('running', $response->status);
        $this->assertSame(2, $response->count);

        $response = self::call('decode_response', ["\xEF\xBB\xBF  {\"status\":\"idle\"}\n"]);
        $this->assertSame('idle', $response->status);

        // A list is valid JSON too.
        $this->assertSame([1, 2], self::call('decode_response', ['[1,2]']));
    }

    /**
     * An empty answer and garbage give null.
     */
    public function test_decode_response_invalid(): void {
        $this->assertNull(self::call('decode_response', ['']));
        $this->assertNull(self::call('decode_response', ['   ']));
        $this->assertNull(self::call('decode_response', ['<html>Error</html>']));
        $this->assertNull(self::call('decode_response', ['{"status":']));
        $this->assertNull(self::call('decode_response', ['} reversed {']));
    }

    /**
     * A JSON object surrounded by noise (PHP notices of the front end) is recovered, with a debugging message.
     */
    public function test_decode_response_noise(): void {
        $raw = "Notice: undefined index in /x.php on line 3\n{\"status\":\"running\"}\n<!-- trailing -->";
        $response = self::call('decode_response', [$raw]);
        $this->assertIsObject($response);
        $this->assertSame('running', $response->status);
        $this->assertDebuggingCalled();
    }

    /**
     * The XML exceptions of the REST server are turned into a message.
     */
    public function test_parse_xml_exception(): void {
        $raw = '<?xml version="1.0" encoding="UTF-8" ?>'."\n"
            .'<EXCEPTION class="moodle_exception">'."\n"
            .'<ERRORCODE>invalidtoken</ERRORCODE>'."\n"
            .'<MESSAGE>Invalid token - token not found</MESSAGE>'."\n"
            .'</EXCEPTION>'."\n";
        $this->assertSame('invalidtoken: Invalid token - token not found', self::call('parse_xml_exception', [$raw]));

        $raw = '<EXCEPTION class="moodle_exception"><MESSAGE>Access denied</MESSAGE></EXCEPTION>';
        $this->assertSame('Access denied', self::call('parse_xml_exception', [$raw]));
    }

    /**
     * Answers that are not XML exceptions give null.
     */
    public function test_parse_xml_exception_not_exception(): void {
        $this->assertNull(self::call('parse_xml_exception', ['{"exception":"moodle_exception"}']));
        $this->assertNull(self::call('parse_xml_exception', ['<RESPONSE><SINGLE/></RESPONSE>']));
        $this->assertNull(self::call('parse_xml_exception', ['<EXCEPTION class="x"><MESSAGE>broken']));
        $this->assertNull(self::call('parse_xml_exception', ['<RESPONSE><EXCEPTION/></RESPONSE>']));
    }
}
