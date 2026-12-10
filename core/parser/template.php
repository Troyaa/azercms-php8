<?php
/* 
| --------------------------------------------------------------
| Frostbite Framework (PHP 8.2+ Compatible)
| --------------------------------------------------------------
| Author:       Steven Wilson
| License:      GNU GPL v3
| Class:        style (Template Parser)
*/

class style
{
    protected string $l_delim = '{';
    protected string $r_delim = '}';
    protected int $loop_limit = 5;

    public function set_delimiters(string $l = '{', string $r = '}'): void
    {
        $this->l_delim = $l;
        $this->r_delim = $r;
    }

    public function parse(?string $source, $data): string
    {
        if ($source === null || $source === '') {
            return '';
        }

        if (!is_array($data)) {
            return $source;
        }

        $replaced_something = true;
        $count = 0;

        while ($replaced_something === true) {
            $replaced_something = false;

            if ($count > $this->loop_limit) {
                break;
            }

            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    // 1. Foreach blokovi: {key} ... {/key}
                    if (str_contains($source, $this->l_delim . '/' . $key . $this->r_delim)) {
                        $regex = preg_quote($this->l_delim . $key . $this->r_delim, '~') . "(.*)" . preg_quote($this->l_delim . '/' . $key . $this->r_delim, '~');
                        preg_match_all("~" . $regex . "~iUs", $source, $matches, PREG_SET_ORDER);

                        foreach ($matches as $match) {
                            $replacement = $this->parse_pair($match[1], $value);
                            if ($replacement === "_PARSER_FALSE_") {
                                continue;
                            }
                            $source = str_replace($match[0], $replacement, $source);
                            $replaced_something = true;
                        }
                    }

                    $dotKey = $key . ".";

                    // 2. Ugniježđeni blokovi: {key.sub} ... {/key.sub}
                    if (str_contains($source, $this->l_delim . "/" . $dotKey)) {
                        $regex = preg_quote($this->l_delim . $dotKey, '~') . "(.*)" . preg_quote($this->r_delim, '~') . "(.*)" . preg_quote($this->l_delim . '/' . $dotKey, '~') . "(.*)" . preg_quote($this->r_delim, '~');
                        preg_match_all("~" . $regex . "~iUs", $source, $matches, PREG_SET_ORDER);

                        foreach ($matches as $match) {
                            $array = $this->parse_array($match[1], $value);
                            $replacement = $this->parse_pair($match[2], $array);
                            if ($replacement === "_PARSER_FALSE_") {
                                continue;
                            }
                            $source = str_replace($match[0], $replacement, $source);
                            $replaced_something = true;
                        }
                    }

                    // 3. Obični ključevi niza: {key.sub}
                    if (str_contains($source, $this->l_delim . $dotKey)) {
                        $regex = preg_quote($this->l_delim . $dotKey, '~') . "(.*)" . preg_quote($this->r_delim, '~');
                        preg_match_all("~" . $regex . "~iUs", $source, $matches, PREG_SET_ORDER);

                        foreach ($matches as $match) {
                            $replacement = $this->parse_array($match[1], $value);
                            if ($replacement === "_PARSER_FALSE_") {
                                continue;
                            }
                            if (is_array($replacement)) {
                                $replacement = "array";
                            }
                            $replacementStr = (string)($replacement ?? '');
                            $source = str_replace($match[0], $replacementStr, $source);

                            if ($replacementStr !== $match[0]) {
                                $replaced_something = true;
                            }
                        }
                    }
                }
            }

            // 4. Pojedinačne varijable: {key}
            foreach ($data as $key => $value) {
                if (is_array($value) || is_object($value)) {
                    continue;
                }

                $match = $this->l_delim . $key . $this->r_delim;
                if (str_contains($source, $match)) {
                    $source = str_replace($match, (string)($value ?? ''), $source);
                    $replaced_something = true;
                }
            }

            ++$count;
        }

        return $source;
    }
    public function parse_array($key, $array)
    {
        if (!is_array($array)) {
            return $array;
        }

        if (str_contains((string)$key, '.')) {
            $args = explode('.', (string)$key);
            $current = $array;

            foreach ($args as $arg) {
                if (is_array($current) && array_key_exists($arg, $current)) {
                    $current = $current[$arg];
                } else {
                    return "_PARSER_FALSE_";
                }
            }

            return $current;
        } else {
            if (array_key_exists($key, $array)) {
                return $array[$key];
            }
        }

        return "_PARSER_FALSE_";
    }

    public function parse_pair($match, $val): string
    {
        $final_out = '';

        if (!is_array($val) || !is_string($match)) {
            return "_PARSER_FALSE_";
        }

        if (str_contains($match, $this->l_delim . $this->l_delim)) {
            $match = str_replace($this->l_delim . $this->l_delim, "[[!", $match);
            $match = str_replace($this->r_delim . $this->r_delim, "!]]", $match);
        }

        $i = 0;

        foreach ($val as $key => $value) {
            if (is_array($value)) {
                $block = $this->parse($match, $value);
            } else {
                $block = str_replace('{value}', (string)($value ?? ''), $match);
            }

            if (str_contains($block, "{loop.")) {
                $block = str_replace("{loop.key}", (string)$key, $block);
                $block = str_replace("{loop.num}", (string)$i, $block);
                $block = str_replace("{loop.count}", (string)($i + 1), $block);
            }

            $final_out .= $block;
            ++$i;
        }

        if (str_contains($final_out, "[[!")) {
            $final_out = str_replace("[[!", $this->l_delim, $final_out);
            $final_out = str_replace("!]]", $this->r_delim, $final_out);
        }

        return $final_out;
    }
}
