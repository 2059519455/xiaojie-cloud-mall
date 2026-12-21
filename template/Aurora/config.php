<?php
// Aurora（晨雾）模板配置文件
// 现代轻商务 · 三端设备识别（PC/平板/手机）
if (!defined('IN_CRONLITE')) {
    exit('Access Denied');
}

$template_info = array(
    'name' => 'Aurora',
    'version' => '1.0',
);

$template_settings = array(
    'aur_show_hero' => array('name' => '显示顶部 Hero 区', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_features' => array('name' => '显示优势亮点', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_stats' => array('name' => '显示数据统计', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_announce' => array('name' => '显示公告栏', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_query' => array('name' => '显示订单查询', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_article' => array('name' => '显示文章列表', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_bottom' => array('name' => '显示站点助手', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_show_warning' => array('name' => '显示下单警告', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
    'aur_slogan' => array('name' => 'Hero 副标题', 'type' => 'text', 'default' => '好物直供 · 即买即发 · 轻松省心', 'placeholder' => '请输入站点口号'),
    'aur_build_time' => array('name' => '显示网站创建时间', 'type' => 'select', 'options' => array('1' => '显示', '0' => '隐藏'), 'default' => '1'),
);
