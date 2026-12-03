<?php

/*
 * A BBCode-to-HTML parser for youthweb.net
 * Copyright (C) 2016-2021  Youthweb e.V. <info@youthweb.net>

 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Youthweb\BBCodeParser;

/**
 * HTML Generation class
 *
 * Inspiried by Fuel\Core\Html
 *
 * @internal
 */

class Html
{
    /**
     * Generates a html un-ordered list tag
     *
     * @param array<mixed> $list list items, may be nested
     * @param array<mixed>|string|false $attr outer list attributes
     *
     * @return string
     */
    public static function ul(array $list = [], $attr = [])
    {
        return static::build_list('ul', $list, $attr);
    }

    /**
     * Generates a html ordered list tag
     *
     * @param array<mixed> $list list items, may be nested
     * @param array<mixed>|string|false $attr outer list attributes
     *
     * @return string
     */
    public static function ol(array $list = [], $attr = [])
    {
        return static::build_list('ol', $list, $attr);
    }

    /**
     * Creates a mailto link.
     *
     * @param string $email The email address
     * @param string|null $text The text value
     * @param string|null $subject The subject
     * @param mixed      $attr
     *
     * @return string The mailto link
     */
    public static function mail_to($email, $text = null, $subject = null, $attr = [])
    {
        $text || ($text = $email);

        $subject && ($subject = '?subject=' . $subject);

        return static::html_tag('a', [
            'href' => 'mailto:' . $email . $subject,
        ] + $attr, $text);
    }

    /**
     * Creates a mailto link with Javascript to prevent bots from picking up the
     * email address.
     *
     * @param string $email the email address
     * @param string|null $text the text value
     * @param string|null $subject the subject
     * @param array<mixed> $attr attributes for the tag
     *
     * @return string the javascript code containg email
     */
    public static function mail_to_safe($email, $text = null, $subject = null, $attr = [])
    {
        $text || ($text = str_replace('@', '[at]', $email));

        $email = explode('@', $email);

        $subject && ($subject = '?subject=' . $subject);

        $attr = static::array_to_attr($attr);
        $attr = ($attr == '' ? '' : ' ') . $attr;

        $output = '<script type="text/javascript">';
        $output .= '(function() {';
        $output .= 'var user = "' . static::escapeJsString($email[0]) . '";';
        $output .= 'var at = "@";';
        $output .= 'var server = "' . static::escapeJsString($email[1]) . '";';
        $output .= "document.write('<a href=\"' + 'mail' + 'to:' + user + at + server + '" . static::escapeJsString($subject) . "\"" . static::escapeJsString($attr) . ">" . static::escapeJsString($text) . "</a>');";
        $output .= '})();';

        return $output . '</script>';
    }

    /**
     * Shortens the displayed text of a url, if the config asks for it
     *
     * @param string $content the url as text
     * @param Config $config  the config
     *
     * @return string the text, shortened or unchanged
     */
    public static function shortenUrlText($content, Config $config)
    {
        if ($config->get('callbacks.url_content.short_url') !== true) {
            return $content;
        }

        // Mindestlänge: 20
        $max_length = max(20, $config->get('callbacks.url_content.short_url_length'));

        // http:// oder anderes am Anfang wegkürzen
        $content = preg_replace('~^[a-z]+://~i', '', $content);

        // Muss die URL gekürzt werden?
        if (strlen($content) > $max_length) {
            // Bsp.: Aus http://www.example.com/irgend/eine/lange/url.html wird
            if ($max_length < 30) {
                // www.example.com/ir…
                $content = substr($content, 0, $max_length - 2) . '…';
            } else {
                // www.example.com/ir…e/url.html
                $content = substr($content, 0, $max_length - 12) . '…' . substr($content, -10);
            }
        }

        return $content;
    }

    /**
     * Escapes a value for the use inside a single or double quoted JavaScript string in a script element.
     *
     * Quotes, backslashes, angle brackets and line breaks are written as escape sequences, so the value
     * can neither end the string nor the script element.
     *
     * @param string $value
     *
     * @return string the escaped value without surrounding quotes
     */
    protected static function escapeJsString($value)
    {
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

        $json = json_encode((string) $value, $flags);

        // U+2028 and U+2029 end a line in JavaScript before ES2019
        return str_replace(["\u{2028}", "\u{2029}"], ['\u2028', '\u2029'], substr($json, 1, -1));
    }

    /**
     * Creates a html link with Config
     *
     * @param string $url     the url
     * @param string $content the text value
     * @param Config $config  the config
     *
     * @return string the html link
     */
    public static function anchorFromConfig($url, $content, Config $config)
    {
        // Lange URLs ggf. kürzen
        if ($url === $content) {
            $content = static::shortenUrlText($content, $config);
        }

        // Attribute für den Link
        $attr = [];

        // Soll ein Target-Attribut gesetzt werden?
        $target = $config->get('callbacks.url_content.target');

        if (! is_null($target)) {
            // target Attribut nicht ändern, wenn wir nach youthweb.net verlinken
            // TODO: In Config verschieben
            $delimiter = '://youthweb.net';

            if (stripos($url, $delimiter) !== false) {
                // strstr() is case-sensitive: an upper case delimiter gives false, read as an empty protocol
                $protocol = strtolower((string) strstr($url, $delimiter, true));

                if ($protocol !== 'https' && $protocol !== 'http') {
                    $attr['target'] = $target;
                }
            } else {
                $attr['target'] = $target;
            }
        }

        return static::anchor($url, $content, $attr);
    }

    /**
     * Creates a html link
     *
     * @param string $href the url
     * @param string|null $text the text value
     * @param array<mixed> $attr the attributes array
     *
     * @return string the html link
     */
    public static function anchor($href, $text = null, $attr = [])
    {
        if (! preg_match('#^(javascript:|\#)# i', $href)) {
            $href = static::buildUrl($href);

            // Trim the trailing slash
            $href = rtrim($href, '/');
        }

        // Create and display a URL hyperlink
        $text ??= $href;

        $attr['href'] = static::escapeSpecialChars($href);

        return static::html_tag('a', $attr, $text);
    }

    /**
     * Creates a html image tag
     *
     * Sets the alt atribute to filename of it is not supplied.
     *
     * @param string $src the source
     * @param array<mixed> $attr the attributes array
     *
     * @return string the image tag
     */
    public static function img($src, $attr = [])
    {
        if (! preg_match('#^(\w+://)# i', $src)) {
            $src = static::buildUrl($src);
        }

        $attr['src'] = $src;
        $attr['alt'] ??= pathinfo($src, PATHINFO_FILENAME);

        return static::html_tag('img', $attr);
    }

    /**
     * Creates a html span tag
     *
     * @param string $content the content
     * @param array<mixed> $attr the attributes array
     *
     * @return string the span tag
     */
    public static function span($content, $attr = [])
    {
        return static::html_tag('span', $attr, $content);
    }

    /**
     * Use htmlspecialchars() on a text
     */
    public static function escapeSpecialChars(string $text): string
    {
        $flags = ENT_COMPAT | ENT_HTML401;

        // The encoding null is the ini setting default_charset; an entity that is already there is not encoded again
        return htmlspecialchars($text, $flags, null, false);
    }

    /**
     * Generates the html for the list methods
     *
     * @param string $type list type (ol or ul)
     * @param array<mixed> $list list items, may be nested
     * @param array<mixed>|string|false $attr tag attributes
     * @param string $indent indentation
     *
     * @return string
     */
    protected static function build_list($type = 'ul', array $list = [], $attr = [], $indent = '')
    {
        $out = '';
        foreach ($list as $val) {
            if (! is_array($val)) {
                $out .= $indent . "\t" . static::html_tag('li', false, $val) . PHP_EOL;
            } else {
                $out .= $indent . "\t" . static::html_tag('li', false, PHP_EOL . static::build_list($type, $val, '', $indent . "\t\t") . $indent . "\t") . PHP_EOL;
            }
        }

        return $indent . static::html_tag($type, $attr, PHP_EOL . $out . $indent) . PHP_EOL;
    }

    /**
     * Create a XHTML tag
     *
     * @param string $tag The tag name
     * @param array<mixed>|string|false $attr The tag attributes
     * @param string|bool $content The content to place in the tag, a void element has none
     *
     * @return string
     */
    protected static function html_tag($tag, $attr = [], $content = '')
    {
        // list of void elements (tags that can not have content)
        static $void_elements = [
            // html4
            'area','base','br','col','hr','img','input','link','meta','param',
            // html5
            'command','embed','keygen','source','track','wbr',
            // html5.1
            'menuitem',
        ];

        // construct the HTML
        $html = '<' . $tag;
        $html .= (empty($attr)) ? '' : ' ' . (is_array($attr) ? static::array_to_attr($attr) : $attr);

        // a void element?
        if (in_array(strtolower($tag), $void_elements)) {
            // these can not have content
            $html .= ' />';
        } else {
            // add the content and close the tag
            $html .= '>' . $content . '</' . $tag . '>';
        }

        return $html;
    }

    /**
     * Takes an array of attributes and turns it into a string for an html tag
     *
     * @param array<mixed> $attr
     *
     * @return string
     */
    protected static function array_to_attr($attr)
    {
        $attr_str = '';

        foreach ((array) $attr as $property => $value) {
            // Ignore null/false
            if ($value === null || $value === false) {
                continue;
            }

            // If the key is numeric then it must be something like selected="selected"
            if (is_numeric($property)) {
                $property = $value;
            }

            $attr_str .= $property . '="' . str_replace('"', '&quot;', $value) . '" ';
        }

        // We strip off the last space for return
        return trim($attr_str);
    }

    /**
     * Completes a URL from its parse_url() parts
     *
     * A path without a leading slash gets one, empty parts are left out and a
     * URL that parse_url() cannot parse gives an empty string.
     *
     * @param string|null $url the URL, a null is read as an empty string
     *
     * @return string the rebuilt URL
     */
    protected static function buildUrl($url)
    {
        $parts = parse_url((string) $url);

        if ($parts === false) {
            return '';
        }

        $result = '';

        if (! empty($parts['scheme'])) {
            $result .= $parts['scheme'] . '://';
        }

        if (! empty($parts['user'])) {
            $result .= $parts['user'];

            if (isset($parts['pass'])) {
                $result .= ':' . $parts['pass'];
            }

            $result .= '@';
        }

        if (! empty($parts['host'])) {
            $result .= $parts['host'];
        }

        if (! empty($parts['port'])) {
            $result .= ':' . $parts['port'];
        }

        $path = $parts['path'] ?? '';

        if ($path !== '' && ! str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        if (! empty($path)) {
            $result .= $path;
        }

        if (! empty($parts['query'])) {
            $result .= '?' . $parts['query'];
        }

        if (! empty($parts['fragment'])) {
            $result .= '#' . $parts['fragment'];
        }

        return $result;
    }
}
