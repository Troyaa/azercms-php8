<?php
if (!defined('ACMS')) {
    header("Location: ../../");
    exit;
}

//- IP
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Cleaning & Encryption Functions
function clean(?string $value)
{
    if ($value === null || $value === '') {
        return false;
    }
    $_CLEAN = preg_replace("/[^A-Za-z0-9]/", "", $value);

    return empty($_CLEAN) ? false : $_CLEAN;
}

function page(?string $value)
{
    if ($value === null || $value === '') {
        return false;
    }
    $_CLEAN = preg_replace("/[^A-Za-z0-9_]/", "", $value);

    return empty($_CLEAN) ? false : $_CLEAN;
}

function strip(?string $value): string
{
    global $connect;

    if ($value === null) {
        return '';
    }

    $cleaned = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    if ($connect instanceof mysqli) {
        return $connect->real_escape_string($cleaned);
    }

    return addslashes($cleaned);
}

// WoW TrinityCore / MaNGOS standardni SHA1 format
function encrypt(string $username, string $password): string
{
    return strtoupper(sha1(strtoupper($username) . ":" . strtoupper($password)));
}

#- Logged In ? -#
function logged(?string $val): string
{
    global $login;

    if ($val === null) {
        return '';
    }

    $before = ['/\{login\=(.*?)\-}(.*?)\{\/login\}/is'];
    $after = !empty($login) ? ['$1'] : ['$2'];

    return preg_replace($before, $after, $val) ?? $val;
}

#- Logged In(ACP) ? -#
function acp(?string $val1): string
{
    global $admin;

    if ($val1 === null) {
        return '';
    }

    $before = ['/\{admin\=(.*?)\-}(.*?)\{\/admin\}/is'];
    $after = !empty($admin) ? ['$1'] : ['$2'];

    return preg_replace($before, $after, $val1) ?? $val1;
}

function bbcode(?string $str): string
{
    if ($str === null || $str === '') {
        return '';
    }

    $token = [
        '/\[b\](.*?)\[\/b\]/is',
        '/\[i\](.*?)\[\/i\]/is',
        '/\[u\](.*?)\[\/u\]/is',
        '/\[url\=(.*?)\](.*?)\[\/url\]/is',
        '/\[url\](.*?)\[\/url\]/is',
        '/\[img\](.*?)\[\/img\]/is',
        '/\[mail\=(.*?)\](.*?)\[\/mail\]/is',
        '/\[mail\](.*?)\[\/mail\]/is',
        '/\[font\=(.*?)\](.*?)\[\/font\]/is',
        '/\[size\=(.*?)\](.*?)\[\/size\]/is',
        '/\[color\=(.*?)\](.*?)\[\/color\]/is',
        '/:big_smile:/is',
        '/:cool:/is',
        '/:hmm:/is',
        '/:lol:/is',
        '/:mad:/is',
        '/:neutral:/is',
        '/:roll:/is',
        '/:sad:/is',
        '/:smile:/is',
        '/:tongue:/is',
        '/:wink:/is',
        '/:yikes:/is',
        '/:bull:/is',
        '/\[item\=(.*?)\](.*?)\[\/item\]/is',
        '/\[spell\=(.*?)\](.*?)\[\/spell\]/is',
        '/:warrior:/is',
        '/:paladin:/is',
        '/:hunter:/is',
        '/:rogue:/is',
        '/:priest:/is',
        '/:dk:/is',
        '/:shaman:/is',
        '/:mage:/is',
        '/:warlock:/is',
        '/:druid:/is',
        '/\[ul\](.*?)\[\/ul\]/is',
        '/\[ol\](.*?)\[\/ol\]/is',
        '/\[li\](.*?)\[\/li\]/is',
    ];

    $tokenized = [
        '<strong>$1</strong>',
        '<em>$1</em>',
        '<u>$1</u>',
        '<a href="https://$1" target="_blank" rel="noopener">$2</a>',
        '<a href="https://$1" target="_blank" rel="noopener">$1</a>',
        '<a href="$1" target="_blank" rel="noopener"><img src="$1" width="125" style="border: 1px solid #200000;" title="Click For Bigger Image" alt="" /></a>',
        '<a href="mailto:$1">$2</a>',
        '<a href="mailto:$1">$1</a>',
        '<span style="font-family: $1;">$2</span>',
        '<span style="font-size: $1px;">$2</span>',
        '<span style="color: #$1;">$2</span>',
        '<img src="./styles/global/images/smilies/big_smile.png" alt="" />',
        '<img src="./styles/global/images/smilies/cool.png" alt="" />',
        '<img src="./styles/global/images/smilies/hmm.png" alt="" />',
        '<img src="./styles/global/images/smilies/lol.png" alt="" />',
        '<img src="./styles/global/images/smilies/mad.png" alt="" />',
        '<img src="./styles/global/images/smilies/neutral.png" alt="" />',
        '<img src="./styles/global/images/smilies/roll.png" alt="" />',
        '<img src="./styles/global/images/smilies/sad.png" alt="" />',
        '<img src="./styles/global/images/smilies/smile.png" alt="" />',
        '<img src="./styles/global/images/smilies/tongue.png" alt="" />',
        '<img src="./styles/global/images/smilies/wink.png" alt="" />',
        '<img src="./styles/global/images/smilies/yikes.png" alt="" />',
        '&bull;',
        '<a href="https://wowhead.com" rel="item=$1">$2</a>',
        '<a href="https://wowhead.com" rel="spell=$1">$2</a>',
        '<span style="color:#C79C6E;">Warrior</span>',
        '<span style="color:#F58CBA;">Paladin</span>',
        '<span style="color:#ABD473;">Hunter</span>',
        '<span style="color:#FFF569;">Rogue</span>',
        '<span style="color:#ffffff;">Priest</span>',
        '<span style="color:#C41F3B;">Death Knight</span>',
        '<span style="color:#0070DE;">Shaman</span>',
        '<span style="color:#69CCF0;">Mage</span>',
        '<span style="color:#9482C9;">Warlock</span>',
        '<span style="color:#FF7D0A;">Druid</span>',
        '<ul>$1</ul>',
        '<ol>$1</ol>',
        '<li>$1</li>',
    ];

    return preg_replace($token, $tokenized, $str) ?? $str;
}

// Valid Email?
function valid_email(?string $link): bool
{
    if (empty($link) || !filter_var($link, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $email = explode("@", $link);
    if (empty($email[1])) {
        return false;
    }

    return checkdnsrr($email[1], "MX");
}

// Random String
function rs(int $length): string
{
    $str = "";
    $chars = "aAbBcCdDeEfFgGhHiIjJkKlLmMnNoOpPqQrRsStTuUvVwWxXyYzZ123456789";
    $size = strlen($chars);
    $num = $length > 0 ? $length : 1;

    for ($i = 0; $i < $num; $i++) {
        $str .= $chars[random_int(0, $size - 1)];
    }

    return $str;
}

function smsg(string $from, string $to, string $title, string $body): void
{
    global $db, $db_data;

    date_default_timezone_set('US/Pacific');
    $date = date("l F d, Y @ g:i A");

    $safeTitle = $db->escape($title);
    $safeBody = $db->escape($body);
    $safeFrom = $db->escape($from);
    $safeTo = $db->escape($to);

    $db->query("INSERT INTO {$db_data}.messages (title, body, sender, user, date, unread, inbox_copy, outbox_copy) VALUES ('{$safeTitle}', '{$safeBody}', '{$safeFrom}', '{$safeTo}', '{$date}', '1', '1', '1')");
}

function npm($value): string
{
    return empty($value) ? "0" : (string) $value;
}

