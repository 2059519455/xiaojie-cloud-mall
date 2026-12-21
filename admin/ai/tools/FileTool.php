<?php

if(!defined('AI_GUARD')) exit('Access Denied');

class FileTool {

    
    private static function root() {
        return realpath(dirname(dirname(dirname(__DIR__))));
    }

    
    private static function safePath($path) {
        $root = self::root();
        if(!$root) return false;
        $path = str_replace('\\', '/', trim($path));
        if($path === '') return false;
        if(strpos($path, '..') !== false) return false;
        
        if(strpos($path, "\0") !== false) return false;
        if(preg_match('#^[a-z]+://#i', $path)) return false;
        $full = realpath($root . '/' . ltrim($path, '/'));
        if($full === false) return false;
        $full = str_replace('\\', '/', $full);
        $root = str_replace('\\', '/', $root);
        
        if($full !== $root && strpos($full, rtrim($root, '/') . '/') !== 0) return false;
        
        if(is_link($full)) return false;
        
        $rel = substr($full, strlen(rtrim($root, '/')) + 1);
        if($rel !== false && $rel !== '') {
            $cur = rtrim($root, '/');
            foreach(explode('/', $rel) as $seg) {
                if($seg === '' || $seg === '.') continue;
                $cur .= '/' . $seg;
                if(is_link($cur)) return false;
            }
        }
        return $full;
    }

    
    public static function read($path) {
        $full = self::safePath($path);
        if(!$full || !is_file($full)) return array('ok' => false, 'data' => null, 'msg' => '文件不存在或路径非法（限站点目录内）');
        $size = filesize($full);
        if($size > 300 * 1024) return array('ok' => false, 'data' => null, 'msg' => '文件过大（>300KB），请分段查看');
        $c = file_get_contents($full);
        if($c === false) return array('ok' => false, 'data' => null, 'msg' => '读取失败');
        if(strlen($c) > 60000) $c = substr($c, 0, 60000) . "\n...（内容过长已截断）";
        return array('ok' => true, 'data' => $c, 'msg' => '已读取 ' . basename($full) . '（' . $size . '字节）');
    }

    
    public static function listDir($path) {
        $full = self::safePath($path);
        if(!$full || !is_dir($full)) return array('ok' => false, 'data' => null, 'msg' => '目录不存在或路径非法');
        $out = array();
        foreach(scandir($full) as $f) {
            if($f === '.' || $f === '..') continue;
            $out[] = is_dir($full . '/' . $f) ? ($f . '/') : $f;
            if(count($out) >= 200) break;
        }
        return array('ok' => true, 'data' => $out, 'msg' => '共 ' . count($out) . ' 项');
    }
}
