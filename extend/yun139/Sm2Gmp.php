<?php
/** 纯 PHP 国密 SM2(C1C3C2) + SM3，使用 gmp */
class Sm2Gmp
{
    const P  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF00000000FFFFFFFFFFFFFFFF';
    const A  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF00000000FFFFFFFFFFFFFFFC';
    const B  = '28E9FA9E9D9F5E344D5A9E4BCF6509A7F39789F515AB8F92DDBCBD414D940E93';
    const N  = 'FFFFFFFEFFFFFFFFFFFFFFFFFFFFFFFF7203DF6B21C6052B53BBF40939D54123';
    const GX = '32C4AE2C1F1981195F9904466A39C9948FE30BBFF2660BE1715A4589334C74C7';
    const GY = 'BC3736A2F4F6779C59BDCEE36B692153D0A9877CC62A474002DF32E52139F0A0';

    private static function p() { static $p = null; if ($p === null) { $p = gmp_init(self::P, 16); } return $p; }

    private static function add($P1, $P2) {
        $p = self::p();
        if ($P1 === null) return $P2;
        if ($P2 === null) return $P1;
        list($x1, $y1) = $P1; list($x2, $y2) = $P2;
        if (gmp_cmp($x1, $x2) === 0) {
            if (gmp_cmp(gmp_mod(gmp_add($y1, $y2), $p), 0) === 0) return null;
            $num = gmp_mod(gmp_add(gmp_mul(gmp_init(3), gmp_mul($x1, $x1)), gmp_init(self::A, 16)), $p);
            $den = gmp_mod(gmp_mul(gmp_init(2), $y1), $p);
        } else {
            $num = gmp_mod(gmp_sub($y2, $y1), $p);
            $den = gmp_mod(gmp_sub($x2, $x1), $p);
        }
        $lam = gmp_mod(gmp_mul($num, gmp_invert($den, $p)), $p);
        $x3 = gmp_mod(gmp_sub(gmp_sub(gmp_mul($lam, $lam), $x1), $x2), $p);
        $y3 = gmp_mod(gmp_sub(gmp_mul($lam, gmp_sub($x1, $x3)), $y1), $p);
        return [$x3, $y3];
    }

    private static function mul($k, $pt) {
        $r = null; $base = $pt;
        while (gmp_cmp($k, 0) > 0) {
            if (gmp_testbit($k, 0)) $r = self::add($r, $base);
            $base = self::add($base, $base);
            $k = gmp_div_q($k, 2);
        }
        return $r;
    }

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
                $w[$j] = (($x ^ self::rotl($x, 15) ^ self::rotl($x, 23)) ^ self::rotl($w[$j-13], 7) ^ $w[$j-6]) & 0xffffffff;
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
                $h = $g; $g = self::rotl($f, 19); $f = $e; $e = self::p0($tt2);
            }
            $v = [($a ^ $v[0]) & 0xffffffff, ($b ^ $v[1]) & 0xffffffff, ($c ^ $v[2]) & 0xffffffff, ($d ^ $v[3]) & 0xffffffff,
                  ($e ^ $v[4]) & 0xffffffff, ($f ^ $v[5]) & 0xffffffff, ($g ^ $v[6]) & 0xffffffff, ($h ^ $v[7]) & 0xffffffff];
        }
        $out = '';
        foreach ($v as $x) $out .= pack('N', $x & 0xffffffff);
        return $out;
    }
    private static function rotl($x, $n) { $n %= 32; return (($x << $n) | ($x >> (32 - $n))) & 0xffffffff; }
    private static function p0($x) { return ($x ^ self::rotl($x, 9) ^ self::rotl($x, 17)) & 0xffffffff; }

    private static function kdf($z, $klen) {
        $out = ''; $ct = 1;
        while (strlen($out) < $klen) { $out .= self::sm3($z . pack('N', $ct)); $ct++; }
        return substr($out, 0, $klen);
    }

    public static function sm3hex($m) { return bin2hex(self::sm3($m)); }

    public static function encrypt($pubHex, $data) {
        $pubHex = ltrim($pubHex, "\x00");
        $x = gmp_init(substr($pubHex, 2, 64), 16);
        $y = gmp_init(substr($pubHex, 66, 64), 16);
        $n = gmp_init(self::N, 16);
        $klen = strlen($data);
        while (true) {
            $k = gmp_mod(gmp_import(random_bytes(32)), $n);
            if (gmp_cmp($k, 0) <= 0) continue;
            $C1 = self::mul($k, [gmp_init(self::GX, 16), gmp_init(self::GY, 16)]);
            $P2 = self::mul($k, [$x, $y]);
            if ($P2 === null) continue;
            $x2 = str_pad(gmp_strval($P2[0], 16), 64, '0', STR_PAD_LEFT);
            $y2 = str_pad(gmp_strval($P2[1], 16), 64, '0', STR_PAD_LEFT);
            $t = self::kdf(hex2bin($x2) . hex2bin($y2), $klen);
            if (trim($t, "\x00") === '') continue;
            $C2 = $data ^ $t;
            $C3 = self::sm3(hex2bin($x2) . $data . hex2bin($y2));
            $c1 = '04' . str_pad(gmp_strval($C1[0], 16), 64, '0', STR_PAD_LEFT) . str_pad(gmp_strval($C1[1], 16), 64, '0', STR_PAD_LEFT);
            return hex2bin($c1) . $C3 . $C2;
        }
    }
}
