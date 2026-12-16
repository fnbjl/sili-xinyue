<?php
/**
 * 纯 PHP 国密 SM2（C1C3C2）+ SM3，仅依赖 bcmath
 */
class Sm2Pure
{
    private static $p  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF00000000FFFFFFFFFFFFFFFF';
    private static $a  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF00000000FFFFFFFFFFFFFFFC';
    private static $b  = '28E9FA9E9D9F5E344D5A9E4BCF6509A7F39789F515AB8F92DDBCBD414D940E93';
    private static $n  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFF7203DF6B21C6052B53BBF40939D54123';
    private static $gx = '32C4AE2C1F1981195F9904466A39C9948FE30BBFF2660BE1715A4589334C74C7';
    private static $gy = 'BC3736A2F4F6779C59BDCEE36B692153D0A9877CC62A474002DF32E52139F0A0';

    private static function hex($dec) { return str_pad(bcdechex($dec), 64, '0', STR_PAD_LEFT); }
    private static function dec($hex) { return hexdec($hex); }

    private static function mod($x, $m) {
        $r = bcmod($x, $m);
        if (bccomp($r, '0') < 0) $r = bcadd($r, $m, 0);
        return $r;
    }
    private static function inv($x, $m) {
        return bcmod(self::bcextgcd($x, $m), $m);
    }
    private static function bcextgcd($a, $b) {
        $old_r = $a; $r = $b; $old_s = '1'; $s = '0';
        while (bccomp($r, '0') != 0) {
            $q = bcdiv($old_r, $r, 0);
            $tmp = bcsub($old_r, bcmul($q, $r, 0), 0); $old_r = $r; $r = $tmp;
            $tmp = bcsub($old_s, bcmul($q, $s, 0), 0); $old_s = $s; $s = $tmp;
        }
        return $old_s;
    }

    // 点加（$p1/$p2 为 [x,y] 十进制字符串数组）
    private static function add($p1, $p2) {
        if ($p1 === null) return $p2;
        if ($p2 === null) return $p1;
        $P = self::$p;
        if (bccomp($p1[0], $p2[0]) == 0) {
            if (bccomp(self::mod(bcadd($p1[1], $p2[1], 0), $P), '0') == 0) return null;
            // 倍点
            $num = self::mod(bcadd(bcmul('3', bcmul($p1[0], $p1[0], 0), 0), self::$a), $P);
            $den = self::mod(bcmul('2', $p1[1], 0), $P);
        } else {
            $num = self::mod(bcsub($p2[1], $p1[1], 0), $P);
            $den = self::mod(bcsub($p2[0], $p1[0], 0), $P);
        }
        $lam = self::mod(bcmul($num, self::inv($den, $P), 0), $P);
        $x3 = self::mod(bcsub(bcsub(bcmul($lam, $lam, 0), $p1[0], 0), $p2[0], 0), $P);
        $y3 = self::mod(bcsub(bcmul($lam, bcsub($p1[0], $x3, 0), 0), $p1[1], 0), $P);
        return [$x3, $y3];
    }

    private static function mul($k, $point) {
        $r = null; $base = $point;
        while (bccomp($k, '0') > 0) {
            if (bcmod($k, '2') === '1') $r = self::add($r, $base);
            $base = self::add($base, $base);
            $k = bcdiv($k, '2', 0);
        }
        return $r;
    }

    // ---------- SM3 ----------
    private static function sm3($msg) {
        $iv = [0x7380166f,0x4914b2b9,0x172442d7,0xda8a0600,0xa96f30bc,0x163138aa,0xe38dee4d,0xb0fb0e4e];
        $len = strlen($msg);
        $msg .= "\x80";
        while (strlen($msg) % 64 != 56) $msg .= "\x00";
        $msg .= pack('N', intdiv($len, 0x100000000)) . pack('N', $len * 8 % 0x100000000);
        $v = $iv;
        for ($i = 0; $i < strlen($msg); $i += 64) {
            $w = [];
            for ($j = 0; $j < 16; $j++) $w[$j] = unpack('N', substr($msg, $i + $j * 4, 4))[1];
            for ($j = 16; $j < 68; $j++) {
                $x = $w[$j-16] ^ $w[$j-9] ^ self::rotl($w[$j-3], 15);
                $w[$j] = ($x ^ self::rotl($x, 15) ^ self::rotl($x, 23)) ^ self::rotl($w[$j-13], 7) ^ $w[$j-6];
                $w[$j] &= 0xffffffff;
            }
            $wp = [];
            for ($j = 0; $j < 64; $j++) $wp[$j] = ($w[$j] ^ $w[$j+4]) & 0xffffffff;
            list($a,$b,$c,$d,$e,$f,$g,$h) = $v;
            for ($j = 0; $j < 64; $j++) {
                $t = $j < 16 ? 0x79cc4519 : 0x7a879d8a;
                $ss1 = self::rotl((self::rotl($a, 12) + $e + self::rotl($t, $j)) & 0xffffffff, 7);
                $ss2 = ($ss1 ^ self::rotl($a, 12)) & 0xffffffff;
                $ff = $j < 16 ? ($a ^ $b ^ $c) : (($a & $b) | ($a & $c) | ($b & $c));
                $gg = $j < 16 ? ($e ^ $f ^ $g) : (($e & $f) | (~$e & $g));
                $tt1 = ($ff + $d + $ss2 + $wp[$j]) & 0xffffffff;
                $tt2 = ($gg + $h + $ss1 + $w[$j]) & 0xffffffff;
                $d = $c; $c = self::rotl($b, 9); $b = $a; $a = $tt1;
                $h = $g; $g = self::rotl($f, 19); $f = $e; $e = $tt2 & 0xffffffff;
            }
            $v = [$a ^ $v[0], $b ^ $v[1], $c ^ $v[2], $d ^ $v[3], $e ^ $v[4], $f ^ $v[5], $g ^ $v[6], $h ^ $v[7]];
        }
        $out = '';
        foreach ($v as $x) $out .= pack('N', $x & 0xffffffff);
        return $out;
    }
    private static function rotl($x, $n) {
        $n %= 32;
        return (($x << $n) | ($x >> (32 - $n))) & 0xffffffff;
    }

    private static function kdf($z, $klen) {
        $out = ''; $ct = 1;
        while (strlen($out) < $klen) {
            $out .= self::sm3($z . pack('N', $ct));
            $ct++;
        }
        return substr($out, 0, $klen);
    }

    // 公钥（hex，04 开头）加密，返回 二进制 C1C3C2
    public static function encrypt($pubHex, $data) {
        $P = self::$p;
        $pubHex = ltrim($pubHex, "\x00");
        $x = self::dec(substr($pubHex, 2, 64));
        $y = self::dec(substr($pubHex, 66, 64));
        $klen = strlen($data);
        while (true) {
            $k = self::randK();
            $C1 = self::mul($k, [self::dec(self::$gx), self::dec(self::$gy)]);
            $P2 = self::mul($k, [$x, $y]);
            if ($P2 === null) continue;
            $x2 = self::hex($P2[0]); $y2 = self::hex($P2[1]);
            $t = self::kdf(hex2bin($x2) . hex2bin($y2), $klen);
            if (strlen(trim($t, "\x00")) === 0) continue;
            $C2 = $data ^ $t;
            $C3 = self::sm3(hex2bin($x2) . $data . hex2bin($y2));
            $c1 = '04' . self::hex($C1[0]) . self::hex($C1[1]);
            return hex2bin($c1) . $C3 . $C2;
        }
    }

    private static function randK() {
        $hex = '';
        for ($i = 0; $i < 8; $i++) $hex .= str_pad(dechex(random_int(0, 0xffffffff)), 8, '0', STR_PAD_LEFT);
        $k = self::mod(hexdec($hex), hexdec(self::$n));
        if (bccomp($k, '1') < 0) return self::randK();
        return $k;
    }

    public static function sm3hex($msg) { return bin2hex(self::sm3($msg)); }
}
