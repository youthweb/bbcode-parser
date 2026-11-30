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

use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\CleanCode\ErrorControlOperator;
use Youthweb\BBCodeParser\Visitor\VisitorUrl;

/**
 * Diese Klasse verwaltet die Config
 */

class Config
{
    /** Keys that only the deprecated parser reads. */
    private const DEPRECATED_KEYS = [
        'filter.image',
        'filter.video',
        'visitor.smiley',
        'visitor.url',
        'parse_smilies',
        'parse_default',
    ];

    /**
     * @var array<mixed> The config data
     */
    protected $data = [];

    /**
     * @var ValidationInterface|null The validation class
     */
    protected $validation;


    /**
     * @var array<string, mixed> default config
     */
    protected $default_config = [
        /*
         * Psr\Cache\CacheItemPoolInterface
         */
        'cacheitempool' => null,
        /*
         * Sollen die Standard BBCodes ersetzt werden?
         * Deprecated since 1.10.0: only the parser reads it.
         */
        'parse_default' => true,
        /*
         * Sollen Smilies ersetzt werden?
         * Deprecated since 1.10.0: only the parser reads it.
         */
        'parse_smilies' => true,
        /*
         * Sollen Urls ersetzt werden?
         */
        'parse_urls' => true,
        /*
         * Sollen BBCodes für h1 bis h6 unterstützt werden?
         */
        'parse_headlines' => false,
        /*
         * Sollen Videos eingebunden werden?
         */
        'embed_videos' => true,
        /*
         * Sollen Bilder eingebunden werden?
         */
        'embed_images' => true,
        /*
         * Max. Höhe von eingebetteten Elementen (in px)
         */
        'embed_maxheight' => 350,
        /*
         * Max. Breite von eingebetteten Elementen (in px)
         */
        'embed_maxwidth' => 425,
        /*
         * Filter für Image und Video Einbettung (FilterInterface oder null)
         * Deprecated since 1.10.0: only the parser reads it.
         */
        'filter' => [
            'image' => null,
            'video' => null,
        ],
        /*
         * Visitors als VisitorInterface, JBBCode\NodeVisitor oder null
         * Deprecated since 1.10.0: only the parser reads it.
         */
        'visitor' => [
            'smiley' => null,
            'url' => null,
        ],
        /*
         * Callback Config
         */
        'callbacks' => [
            'email_content' => [
                'protect_email' => false,
            ],
            'url_content' => [
                'short_url' => false, // Lange URLs kürzen?
                'short_url_length' => 55, // Maximale Anzeigelänge für URLs (mind. 20 möglich)
                'target' => '_blank', // null, wenn kein target gesetzt werden soll
            ],
            'color_param' => [
                // Erlaubte Farbnamen; siehe auch: (@link http://www.w3schools.com/cssref/css_colornames.asp)
                'allowed_colors' => ['Red', 'Green', 'Blue', 'Yellow', 'Black', 'White', 'Orange', 'Grey'],
                // Standard-Farbe
                'default_color' => 'Red',
            ],
            'size_param' => [
                'max_size' => 150,
                'min_size' => 75,
            ],
            'image' => [
                'force_check' => true,
            ],
        ],
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->data = $this->default_config;

        // The default for the deprecated parser, it goes with it (#148). Not through set():
        // the library sets it itself, that is no use of a deprecated key.
        $this->data['visitor']['url'] = new VisitorUrl(); // @phpstan-ignore new.deprecatedClass
    }

    /**
     * Set a config value
     *
     * @param string $key   The key
     * @param mixed  $value The value
     *
     * @return self
     */
    public function set($key, $value)
    {
        $nested = $value;

        foreach (array_reverse(explode('.', $key)) as $part) {
            $nested = [$part => $nested];
        }

        $this->triggerDeprecations($nested);

        $keys = explode('.', $key);

        $array = &$this->data;

        while (isset($keys[1])) {
            $_key = array_shift($keys);

            if (ctype_digit($_key)) {
                // Make the key an integer
                $_key = (int) $_key;
            }

            $array[$_key] ??= [];

            $array = &$array[$_key];
        }

        // Set key on inner-most array
        $array[array_shift($keys)] = $value;

        return $this;
    }

    /**
     * Get a config value
     *
     * @param string $key     The key
     * @param mixed  $default The default value
     *
     * @return mixed
     */
    public function get($key, $default = null)
    {
        $keys = explode('.', $key);

        $array = $this->data;

        do {
            $_key = array_shift($keys);

            if (ctype_digit($_key)) {
                // Make the key an integer
                $_key = (int) $_key;
            }

            if (! isset($array[$_key])) {
                // Unable to dig deeper
                break;
            }

            if ($keys !== []) {
                if (! is_array($array[$_key])) {
                    // Unable to dig deeper
                    break;
                }

                // Dig down into the next part of the path
                $array = $array[$_key];
            } else {
                // Found the requested value
                return $array[$_key];
            }
        } while ($keys);

        return $default;
    }

    /**
     * Returns the validation class
     *
     * @return ValidationInterface The validation class
     */
    public function getValidation()
    {
        $this->validation ??= new Validation($this);

        return $this->validation;
    }

    /**
     * Merge a config array
     *
     * Undocumented function long description
     *
     * @param array<mixed> $config The config
     *
     * @return self
     */
    public function mergeRecursive(array $config)
    {
        $this->triggerDeprecations($config);

        $this->data = array_replace_recursive($this->data, $config);

        return $this;
    }

    /**
     * Triggers a deprecation for every deprecated key that the caller sets.
     *
     * @param array<mixed> $config
     */
    // A deprecation notice is silenced: only an error handler that asks for it sees it.
    #[SuppressWarnings(ErrorControlOperator::class)]
    private function triggerDeprecations(array $config): void
    {
        foreach (self::DEPRECATED_KEYS as $key) {
            $value = $config;

            foreach (explode('.', $key) as $part) {
                if (! is_array($value) || ! array_key_exists($part, $value)) {
                    continue 2;
                }

                $value = $value[$part];
            }

            @trigger_error(sprintf('Since youthweb/bbcode-parser 1.10.0: the config key "%s" is deprecated, "%s" does not read it.', $key, Engine::class), E_USER_DEPRECATED);
        }
    }
}
