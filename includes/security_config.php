<?php
// 代码层防护开关（由后台「安全中心」写入，全局即时生效）
// csrf_guard    : 全局 CSRF POST 守卫（user/admin 普通页面表单）
// csrf_inject   : 输出缓冲自动注入 csrf_token 隐藏域 / window.CSRF_TOKEN
// xss_filter    : XSS 输出转义（h() 统一转义用户可控字段）
// tls_verify    : 对外 HTTPS 请求校验证书
// referer_check : Referer 同源校验
// upload_check  : 图片上传格式/真伪校验
return array(
    'csrf_guard'    => 1,
    'csrf_inject'   => 1,
    'xss_filter'    => 1,
    'tls_verify'    => 1,
    'referer_check' => 1,
    'upload_check'  => 1,
);
