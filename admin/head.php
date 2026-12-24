<?php
if(!defined('IN_CRONLITE'))exit();
@header('Content-Type: text/html; charset=UTF-8');

$scriptpath=str_replace('\\','/',$_SERVER['SCRIPT_NAME']);
$scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$siteurl = (is_https() ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].$scriptpath.'/';


if(!defined('KEEP_SESSION_OPEN') && PHP_SESSION_ACTIVE === session_status()) {
	
	$__bn2 = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME'], '.php') : '';
	$__writers2 = array('ai_optimize','ajax','ajax_app','login','qrlogin',
	                    'shoplist','supshoplist','supshoplist2','code','overview','supreport');
	if(!in_array($__bn2, $__writers2, true)) {
		@session_write_close();
	}
}




$cdnLocalDir = ROOT . 'assets/cdn/';



$cdnLocalUrl = $siteurl . 'assets/cdn/';   
$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$__rootFs  = str_replace('\\', '/', realpath(ROOT));
if($__docRoot !== '' && $__rootFs !== '' && strpos($__rootFs, $__docRoot) === 0) {
    $__base = substr($__rootFs, strlen($__docRoot));       
    $cdnLocalUrl = (is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $__base . '/assets/cdn/';
}


$cdnpublic = $cdnLocalUrl;
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
  <meta charset="utf-8"/>
  <meta name="renderer" content="webkit"/>
  <meta name="force-rendering" content="webkit"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?php echo $title ?></title>
  <?php if(!empty($conf['favicon'])){echo '<link rel="icon" href="'.htmlspecialchars($conf['favicon']).'" type="image/x-icon" />';}?>
  <link href="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/appui/css/main.css?ver=<?php echo asset_ver() ?>">
  <link rel="stylesheet" href="../assets/appui/css/themes.css?ver=<?php echo asset_ver() ?>">
  <?php
  
  
  $__theme = isset($_COOKIE['optionThemeColor']) ? trim($_COOKIE['optionThemeColor']) : '';
  $__theme_ok = false;
  if($__theme !== '') {
      
      if(preg_match('#^(\.\./|/|https?://)[^\s"\x27<>]*\.css(\?.*)?$#i', $__theme)) {
          $__theme_ok = true;
      }
  }
  if(!$__theme_ok) { $__theme = '../assets/appui/css/themes/passion-2.4.css'; }
  ?>
  <link id="theme-link" rel="stylesheet" href="<?php echo htmlspecialchars($__theme, ENT_QUOTES, 'UTF-8');?>">
  <script src="<?php echo $cdnpublic?>jquery/2.1.4/jquery.min.js"></script>
  <script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
  <script src="../assets/appui/js/plugins.js?ver=<?php echo asset_ver() ?>"></script>
  <script src="../assets/appui/js/app2.js?ver=<?php echo asset_ver() ?>"></script>
  <!--[if lt IE 9]>
    <script src="<?php echo $cdnpublic?>html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="<?php echo $cdnpublic?>respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
  <?php
  
  if(!empty($conf['font_beautify']) && $conf['font_beautify'] == 1){
      $font_family = isset($conf['font_family']) ? $conf['font_family'] : 'default';
      $google_fonts = array(
          'playfair'   => 'Playfair+Display:wght@400;700',
          'montserrat' => 'Montserrat:wght@300;400;500;700',
          'pacifico'   => 'Pacifico',
          'dancing'    => 'Dancing+Script:wght@400;700',
          'lobster'    => 'Lobster',
          'raleway'    => 'Raleway:wght@300;400;500;700',
          'oswald'     => 'Oswald:wght@300;400;500;700',
      );
      if(isset($google_fonts[$font_family])){
          $font_url = 'https://fonts.googleapis.com/css2?family=' . $google_fonts[$font_family] . '&display=swap&subset=latin,latin-ext';
          echo '<script>window.addEventListener("load",function(){try{'
             . 'var l=document.createElement("link");l.rel="stylesheet";'
             . 'l.href=' . json_encode($font_url, JSON_UNESCAPED_SLASHES) . ';'
             . 'document.head.appendChild(l);}catch(e){}});</script>';
      }
  } ?>
  <!-- 鼠标美化效果 -->
  <?php if($conf['mouse_beautify'] == 1){
      $mouse_style = $conf['mouse_style'] ?? 'default';
  ?>
  <style>
    <?php if($mouse_style == 'cute'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff69b4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4"></path><path d="M12 8h.01"></path></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff69b4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'modern'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="%2300bfff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="%2300bfff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'game'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff4500" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff4500" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'star'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ffd700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ffd700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'heart'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff6b9d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ff6b9d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'arrow'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%234ecdc4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%234ecdc4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'cross'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%2395e1d3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%2395e1d3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'drop'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23a8e6cf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23a8e6cf" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } elseif($mouse_style == 'triangle'){ ?>
    body {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ffaaa5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 22h20L12 2z"></path></svg>'), auto;
    }
    a, button, input, select, textarea {
      cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="%23ffaaa5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"></path><path d="M2 17l10 5 10-5"></path><path d="M2 12l10 5 10-5"></path></svg>'), pointer;
    }
    <?php } ?>
  </style>
  <?php } ?>
  
  <!-- 字体美化效果 -->
  <?php if($conf['font_beautify'] == 1){
      $font_family = $conf['font_family'] ?? 'default';
      $font_size = $conf['font_size'] ?? '14px';
      $font_color = $conf['font_color'] ?? '#333333';
  ?>
  <style>
    <?php if($font_family != 'default'){
        $font_map = [
            'sans-serif' => '"Microsoft YaHei", Arial, sans-serif',
            'serif' => '"SimSun", serif',
            'monospace' => '"Consolas", "Courier New", monospace',
            'cursive' => '"KaiTi", cursive',
            'fantasy' => '"Arial Black", fantasy',
            'lisu' => '"LiSu", "KaiTi", cursive',
            'kaiti' => '"KaiTi", "Noto Serif SC", serif',
            'fangsong' => '"FangSong", "SimSun", serif',
            'playfair' => '"Playfair Display", Georgia, serif',
            'montserrat' => '"Montserrat", "Microsoft YaHei", sans-serif',
            'pacifico' => '"Pacifico", cursive',
            'dancing' => '"Dancing Script", cursive',
            'lobster' => '"Lobster", cursive',
            'raleway' => '"Raleway", "Microsoft YaHei", sans-serif',
            'oswald' => '"Oswald", "Microsoft YaHei", sans-serif'
        ];
        $selected_font = $font_map[$font_family] ?? '"Microsoft YaHei", Arial, sans-serif';
    ?>
    body {
      font-family: <?php echo $selected_font; ?>;
      font-size: <?php echo $font_size; ?>;
      color: <?php echo $font_color; ?>;
    }
    h1, h2, h3, h4, h5, h6, p, a, span, div, input, button, select, textarea, li {
      font-family: inherit;
      font-size: inherit;
      color: inherit;
    }
    <?php } ?>
  </style>
  <?php } ?>
  <!-- Layui Layer 弹层组件 (v2.9.16 本地版) -->
  <link href="../assets/layui/css/layui.css?ver=<?php echo asset_ver() ?>" rel="stylesheet"/>
  <script src="../assets/layui/layui.js?ver=<?php echo asset_ver() ?>"></script>
  <script>
  /* CSRF token 自动注入 */
  (function(){
    if(typeof jQuery==='undefined')return;
    if(jQuery._csrfPrefilterInstalled)return;jQuery._csrfPrefilterInstalled=true;
    jQuery.ajaxPrefilter(function(options,original,xhr){
      try{
        var t=window.CSRF_TOKEN;if(!t)return;
        var m=(options.type||original.type||'GET').toUpperCase();if(m!=='POST')return;
        if(options.data&&(options.data instanceof FormData||Object.prototype.toString.call(options.data)==='[object FormData]'))return;
        if(options.processData===false)return;
        options.data=options.data||{};
        if(typeof options.data==='string')options.data+='&csrf_token='+encodeURIComponent(t);
        else if(jQuery.isPlainObject(options.data)&&!('csrf_token' in options.data))options.data.csrf_token=t;
      }catch(e){}
    });
  })();
  // 全局 layer 对象，兼容旧版直接调用 layer.xxx 的写法
  var layer;
  layui.use(['layer'], function(){
    layer = layui.layer;
    // 全局默认配置
    layer.config({
      anim: 0,
      shade: [0.3, '#000'],
      shadeClose: false,
      resize: true,
      scrollbar: true,
      maxmin: false
    });

    // 兼容旧版layer.msg默认图标行为
    var _layer_msg = layer.msg;
    layer.msg = function(content, options, end){
      if(typeof options === 'function'){
        end = options;
        options = {};
      }
      options = options || {};
      // 如果没有指定icon，根据内容自动判断
      if(typeof options.icon === 'undefined'){
        var text = String(content).toLowerCase();
        if(text.indexOf('成功') !== -1 || text.indexOf('保存') !== -1 || text.indexOf('完成') !== -1){
          options.icon = 1; // 成功图标
        }else if(text.indexOf('失败') !== -1 || text.indexOf('错误') !== -1 || text.indexOf('超时') !== -1 || text.indexOf('异常') !== -1){
          options.icon = 2; // 失败图标
        }else if(text.indexOf('加载') !== -1 || text.indexOf('请稍候') !== -1){
          options.icon = 16; // 加载图标
        }
      }
      return _layer_msg(content, options, end);
    };

        // 全站交互适配层：原生 alert/confirm → layer，统一 AJAX 工具
    // 1) 覆盖原生 alert → layer.msg（alert 无返回值依赖，全局覆盖安全）
    window.alert = function(msg){ layer.msg(String(msg), {icon:0, time:2500}); };

    // 2) LA 全局工具：确认 / 提示 / 加载 / AJAX
    window.LA = {
      confirm: function(msg, onOk, srcEl, opt){
        opt = opt || {};
        var cfg = {icon:3, title:'提示', btn:['确定','取消']};
        for(var k in opt){ cfg[k] = opt[k]; }
        layer.confirm(String(msg), cfg, function(idx){
          layer.close(idx);
          if(typeof onOk === 'function'){ onOk(srcEl); }
          else if(srcEl){
            // 未提供回调时，执行元素原本的默认动作（跳转 / 提交）
            if(srcEl.tagName === 'A' && srcEl.getAttribute('href')){
              var href = srcEl.getAttribute('href');
              if(href && href !== '#' && href.indexOf('javascript') !== 0){
                if(srcEl.getAttribute('target') === '_blank') window.open(href, '_blank');
                else window.location.href = href;
              }
            } else if(srcEl.form){ srcEl.form.submit(); }
          }
        });
      },
      msg: function(msg, ok){ layer.msg(String(msg), {icon: (ok === false ? 2 : 1)}); },
      load: function(msg){ return layer.msg(msg || '处理中...', {icon:16, shade:0.1, time:0}); },
      confirmAsync: function(msg, opt){
        return new Promise(function(resolve){
          opt = opt || {};
          var cfg = {icon:3, title:'提示', btn:[opt.okText||'确定', opt.cancelText||'取消']};
          for(var k in (opt.layerOpt||{})){ cfg[k] = opt.layerOpt[k]; }
          layer.confirm(String(msg), cfg, function(idx){ layer.close(idx); resolve(true); },
            function(idx){ layer.close(idx); resolve(false); });
        });
      },
      ajax: function(opt){
        opt = opt || {};
        var loadIdx = opt.silent ? null : LA.load(opt.loading || '处理中...');
        var jqOpt = {
          type: opt.type || 'POST',
          dataType: opt.dataType || 'json',
          data: opt.data || {},
          url: opt.url,
          success: function(res){
            if(loadIdx !== null) layer.close(loadIdx);
            var ok = false;
            if(opt.isOk && typeof opt.isOk === 'function') ok = !!opt.isOk(res);
            else if(res && typeof res === 'object'){
              ok = (res.code === 0 || res.code === '0' || res.success === true || res.status === 1);
            } else if(res === 'ok' || res === 1 || res === '1'){ ok = true; }
            var m = (res && (res.msg || res.message)) ? (res.msg || res.message) : (ok ? '操作成功' : '操作失败');
            layer.msg(String(m), {icon: ok ? 1 : 2});
            if(ok && typeof opt.onOk === 'function') opt.onOk(res);
            if(!ok && typeof opt.onFail === 'function') opt.onFail(res);
          },
          error: function(xhr){
            if(loadIdx !== null) layer.close(loadIdx);
            var t = (xhr.responseText || '').substring(0, 120);
            layer.msg('请求失败：' + (xhr.status || t), {icon:2});
            if(typeof opt.onError === 'function') opt.onError(xhr);
          },
          complete: function(){ if(typeof opt.onComplete === 'function') opt.onComplete(); }
        };
        if(opt.form) jqOpt.data = $(opt.form).serialize();
        $.ajax(jqOpt);
      }
    };

    // 3) DOM 拦截：把 onclick="return confirm(...)" 自动重写为 layer 确认
    //    保留 confirm 之后的语句作为确认回调；无额外语句时执行元素默认动作
    function laRewriteConfirm(el){
      var oc = el.getAttribute && el.getAttribute('onclick');
      if(!oc || oc.indexOf('confirm(') === -1 || el.getAttribute('data-la-confirm')) return;
      var m = oc.match(/^\s*return\s+confirm\(([\s\S]*?)\)\s*;?([\s\S]*)$/);
      if(!m) return;
      var expr = m[1];
      var rest = (m[2] || '').replace(/^\s*/, '').replace(/;\s*$/, '');
      // 有后续语句时作为确认回调；无后续语句时不传回调，让 LA.confirm 执行元素默认动作（跳转/提交）
      var newOc = rest
        ? ('LA.confirm(' + expr + ', function(){' + rest + ';}, this); return false;')
        : ('LA.confirm(' + expr + ', null, this); return false;');
      el.setAttribute('onclick', newOc);
      el.setAttribute('data-la-confirm', '1');
    }
    function laInitConfirmRewrite(){
      var nodes = document.querySelectorAll('[onclick*="confirm("]');
      for(var i = 0; i < nodes.length; i++){ laRewriteConfirm(nodes[i]); }
    }
    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', laInitConfirmRewrite);
    else laInitConfirmRewrite();
    // 供动态插入元素后手动调用
    window.laBindConfirm = laInitConfirmRewrite;

    // 4) 全局同步表单 → AJAX 异步提交（服务端零改动）
    //    拦截普通 <form method=post>，跳过：登录、文件上传、自定义 onsubmit、显式 data-no-ajax
    function laInitAjaxForms(){
      var forms = document.querySelectorAll('form[method="post"], form[method="POST"]');
      for(var i = 0; i < forms.length; i++){
        (function(form){
          if(form.getAttribute('data-la-ajax')) return;
          var noAjax = form.hasAttribute('data-no-ajax')
            || (form.getAttribute('enctype') || '').indexOf('multipart') >= 0
            || (form.getAttribute('onsubmit') || '').length > 0
            || /\blocation\b|\blogin\b/.test(form.action || '')
            || (form.querySelector('input[type="file"]') !== null);
          if(noAjax){ form.setAttribute('data-la-ajax', 'skip'); return; }
          form.setAttribute('data-la-ajax', '1');
          form.addEventListener('submit', function(e){
            e.preventDefault();
            var loadIdx = layer.msg('提交中...', {icon:16, shade:0.1, time:0});
            var submitBtn = form.querySelector('[type="submit"], button[type="submit"]');
            if(submitBtn) submitBtn.disabled = true;
            $.ajax({
              url: form.action || window.location.href,
              type: 'POST',
              data: $(form).serialize(),
              dataType: 'html',
              success: function(html){
                layer.close(loadIdx);
                if(submitBtn) submitBtn.disabled = false;
                var $doc = $('<div></div>').html(html);
                // 成功提示：优先取 alert-success / 含"成功/保存"的提示
                var okText = $doc.find('.alert-success').first().text().replace(/\s+/g,' ').trim();
                var errText = $doc.find('.alert-danger, .alert-error').first().text().replace(/\s+/g,' ').trim();
                var redirect = (html.match(/location\.href\s*=\s*['"]([^'"]+)['"]/) || [])[1];
                if(errText){ layer.msg(errText, {icon:2}); return; }
                if(okText){ layer.msg(okText || '保存成功', {icon:1}); }
                else { layer.msg('保存成功', {icon:1}); }
                if(redirect){ setTimeout(function(){ window.location.href = redirect; }, 600); }
              },
              error: function(xhr){
                layer.close(loadIdx);
                if(submitBtn) submitBtn.disabled = false;
                layer.msg('提交失败：' + (xhr.status || '网络错误'), {icon:2});
              }
            });
          });
        })(forms[i]);
      }
    }
    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', laInitAjaxForms);
    else laInitAjaxForms();
    window.laBindForms = laInitAjaxForms;
  });
  </script>
  <!-- /Layui Layer -->
  <!-- 侧边导航体验增强 -->
<style>
/* 菜单搜索框 */
#navSearchWrap{position:relative;padding:10px 14px 6px}
#navSearch{width:100%;box-sizing:border-box;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);border-radius:8px;color:#fff;padding:7px 30px 7px 12px;font-size:12.5px;outline:none;transition:border-color .2s,background .2s}
#navSearch::placeholder{color:rgba(255,255,255,.45)}
#navSearch:focus{border-color:rgba(255,255,255,.45);background:rgba(255,255,255,.12)}
#navSearchWrap>i{position:absolute;right:24px;top:17px;color:rgba(255,255,255,.5);font-size:13px;pointer-events:none}
/* 一级菜单项 */
#sidebar .sidebar-nav>li>a{position:relative;transition:background .18s,color .18s}
#sidebar .sidebar-nav>li>a .sidebar-nav-icon{width:18px;text-align:center;font-size:15px}
#sidebar .sidebar-nav>li>a:hover{background:rgba(255,255,255,.06)!important}
#sidebar .sidebar-nav>li.active>a:before{content:"";position:absolute;left:0;top:4px;bottom:4px;width:3px;border-radius:0 3px 3px 0;background:#4f46e5}
/* 二级子项：缩进 + 圆点 + hover */
#sidebar .sidebar-nav>li>ul>li>a{position:relative;padding-left:38px!important;font-size:12.5px;transition:background .15s,color .15s,padding-left .15s}
#sidebar .sidebar-nav>li>ul>li>a:before{content:"";position:absolute;left:26px;top:50%;width:5px;height:5px;margin-top:-2.5px;border-radius:50%;background:rgba(255,255,255,.28);transition:background .15s,transform .15s}
#sidebar .sidebar-nav>li>ul>li>a:hover{background:rgba(255,255,255,.06)!important;padding-left:42px!important}
#sidebar .sidebar-nav>li>ul>li>a:hover:before{background:#60a5fa;transform:scale(1.3)}
#sidebar .sidebar-nav>li>ul>li.active>a{background:rgba(79,70,229,.16)!important;color:#fff!important;font-weight:600}
#sidebar .sidebar-nav>li>ul>li.active>a:before{background:#818cf8;transform:scale(1.3)}
/* 折叠展开平滑 */
#sidebar .sidebar-nav>li>ul{transition:max-height .25s ease}
/* 徽标数字对齐 */
#sidebar .sidebar-nav .label{border-radius:10px;font-size:10px;padding:2px 6px}
/* 搜索过滤时隐藏的项 */
#sidebar .sidebar-nav>li.nav-hidden,#sidebar .sidebar-nav>li>ul>li.nav-hidden{display:none!important}
/* 搜索无结果提示 */
#navNoResult{display:none;padding:14px;text-align:center;color:rgba(255,255,255,.5);font-size:12.5px}
/* 迷你侧栏下隐藏搜索框 */
.sidebar-mini #navSearchWrap{display:none}
/* 徽标数据更新时间提示 */
#navFreshTip{padding:2px 14px 8px;text-align:center;color:rgba(255,255,255,.4);font-size:10.5px}
/* 暗色模式（全量覆盖） */
html[data-theme="dark"],html[data-theme="dark"] body{background:#0d1420!important;color:#dbe4ef!important}
html[data-theme="dark"] #page-content,
html[data-theme="dark"] #page-wrapper,
html[data-theme="dark"] .page-content{background-color:#0d1420!important;color:#dbe4ef!important}
html[data-theme="dark"] #main-container,
html[data-theme="dark"] .content-header,
html[data-theme="dark"] .block,
html[data-theme="dark"] .block-title,
html[data-theme="dark"] .well,
html[data-theme="dark"] .thumbnail,
html[data-theme="dark"] .panel,
html[data-theme="dark"] .panel-heading,
html[data-theme="dark"] .panel-body,
html[data-theme="dark"] .panel-footer,
html[data-theme="dark"] .list-group-item,
html[data-theme="dark"] .modal-content,
html[data-theme="dark"] .dropdown-menu{background-color:#16212f!important;color:#dbe4ef!important;border-color:#26374a!important}
html[data-theme="dark"] .block-title{background:#131d2a!important;border-bottom:1px solid #26374a!important}
html[data-theme="dark"] .content-header{background:#131d2a!important}
/* 表格 */
html[data-theme="dark"] .table,
html[data-theme="dark"] .table>thead>tr>th,
html[data-theme="dark"] .table>tbody>tr>td,
html[data-theme="dark"] .table>tfoot>tr>td,
html[data-theme="dark"] .table-bordered,
html[data-theme="dark"] .table-bordered>thead>tr>th,
html[data-theme="dark"] .table-bordered>tbody>tr>td{color:#cbd5e1!important;border-color:#26374a!important;background-color:transparent!important}
html[data-theme="dark"] .table>thead>tr>th{background:#1b2838!important;color:#dbe4ef!important}
html[data-theme="dark"] .table-striped>tbody>tr:nth-of-type(odd){background-color:#1a2635!important}
html[data-theme="dark"] .table-hover>tbody>tr:hover{background-color:#223049!important}
/* 文字 */
html[data-theme="dark"] h1,html[data-theme="dark"] h2,html[data-theme="dark"] h3,
html[data-theme="dark"] h4,html[data-theme="dark"] h5,html[data-theme="dark"] h6,
html[data-theme="dark"] p,html[data-theme="dark"] small,html[data-theme="dark"] span,
html[data-theme="dark"] .text-muted,html[data-theme="dark"] .text-primary,
html[data-theme="dark"] .text-info,html[data-theme="dark"] .text-success,
html[data-theme="dark"] .text-warning,html[data-theme="dark"] .text-danger{color:#cbd5e1!important}
html[data-theme="dark"] a{color:#7aa2f7!important}
html[data-theme="dark"] hr{border-color:#26374a!important}
/* 表单 */
html[data-theme="dark"] .form-control,html[data-theme="dark"] .input-sm,
html[data-theme="dark"] input,html[data-theme="dark"] select,html[data-theme="dark"] textarea{background:#1b2838!important;color:#e5edf7!important;border-color:#2f4156!important}
html[data-theme="dark"] .form-control[readonly]{background:#131d2a!important}
html[data-theme="dark"] .input-group-addon{background:#243449!important;color:#cbd5e1!important;border-color:#2f4156!important}
html[data-theme="dark"] .checkbox label,html[data-theme="dark"] .radio label{color:#cbd5e1!important}
/* 按钮 */
html[data-theme="dark"] .btn{text-shadow:none!important}
html[data-theme="dark"] .btn-default{background:#243449!important;color:#dbe4ef!important;border-color:#33475f!important}
html[data-theme="dark"] .btn-primary{background:#2f6fed!important;border-color:#2f6fed!important;color:#fff!important}
html[data-theme="dark"] .btn-success{background:#1f9d63!important;border-color:#1f9d63!important;color:#fff!important}
html[data-theme="dark"] .btn-info{background:#17859c!important;border-color:#17859c!important;color:#fff!important}
html[data-theme="dark"] .btn-warning{background:#b47a13!important;border-color:#b47a13!important;color:#fff!important}
html[data-theme="dark"] .btn-danger{background:#c0392b!important;border-color:#c0392b!important;color:#fff!important}
/* 标签 / 分页 / 提示 / 选项卡 */
html[data-theme="dark"] .label,html[data-theme="dark"] .badge{opacity:.92}
html[data-theme="dark"] .pagination>li>a,html[data-theme="dark"] .pagination>li>span{background:#1b2838!important;color:#cbd5e1!important;border-color:#2f4156!important}
html[data-theme="dark"] .pagination>.active>a{background:#2f6fed!important;border-color:#2f6fed!important}
html[data-theme="dark"] .alert{background:#1b2838!important;color:#cbd5e1!important;border-color:#2f4156!important}
html[data-theme="dark"] .nav-tabs>li>a{color:#93a3b8!important}
html[data-theme="dark"] .nav-tabs>li.active>a{background:#1b2838!important;color:#e5edf7!important;border-color:#2f4156!important}
/* 导航栏 / 页脚 / 进度 / 模态 */
html[data-theme="dark"] .navbar,html[data-theme="dark"] .navbar-inverse{background:#101b2a!important;border-color:#1c2b3f!important}
html[data-theme="dark"] .footer,html[data-theme="dark"] footer{color:#8090a5!important}
html[data-theme="dark"] .progress{background:#1b2838!important}
html[data-theme="dark"] .modal-header,html[data-theme="dark"] .modal-footer{background:#16212f!important;border-color:#26374a!important}
html[data-theme="dark"] .close{color:#cbd5e1!important}
#themeToggleBtn{border:0;background:rgba(255,255,255,.14);color:#fff;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;margin:4px 2px;border-radius:8px;cursor:pointer;transition:background .2s}
#themeToggleBtn:hover{background:rgba(255,255,255,.26)}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
    // 暗色模式（需在最早应用，避免闪屏）
  var themeBtn=document.getElementById('themeToggleBtn');
  function applyTheme(t){
    document.documentElement.setAttribute('data-theme',t);
    if(themeBtn) themeBtn.innerHTML='<i class="fa '+(t==='dark'?'fa-sun-o':'fa-moon-o')+'"></i>';
    try{localStorage.setItem('xh_admin_theme',t);}catch(e){}
  }
  var saved='light';try{saved=localStorage.getItem('xh_admin_theme')||'light';}catch(e){}
  applyTheme(saved);
  if(themeBtn) themeBtn.addEventListener('click',function(){
    applyTheme(document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark');
  });

    // 菜单搜索（支持中文/拼音首字母/英文缩写）
  var input=document.getElementById('navSearch');
  if(!input)return;
  var nav=document.querySelector('#sidebar ul.sidebar-nav');
  if(!nav)return;
  var topLis=Array.prototype.slice.call(nav.children).filter(function(el){return el.tagName==='LI'});
  // 拼音首字母映射表（常见菜单关键字）
  var pyMap={
    '控制台':'kzt','后台首页':'hbsy','系统概况':'xtgk',
    '订单管理':'ddgl','订单列表':'ddlb','支付订单':'zfdd','退款审核':'tksh','新版订单查询':'xbddcx','数据导出中心':'sjdczx',
    '商品管理':'spgl','分类列表':'fllb','商品列表':'splb','加价模板':'jjmb','指定地区加价':'zddqjj','商品介绍替换':'spjsth','秒杀商品管理':'msspgl','商品动态':'spdt','兑换卡密':'dhkm',
    '发卡管理':'fkgl','库存管理':'kcgl','添加卡密':'tjkm',
    '客户与分站':'kyfz','分站列表':'fzlb','密价用户':'mjyh','用户列表':'yhlb','收支明细':'szmx','余额提现':'yctx','用户转账设置':'yhzzsz','加款卡密':'jkmk','分站排行':'fzph','站点任务管理':'zdrwgl',
    '供货管理':'ghgl','供货商相关配置':'ghgsxgpz','供货商列表':'ghgslb','审核商品':'shsp','收支明细':'szmx','收益排行':'syph','举报处理':'jbcl',
    '支付管理':'zfgl','支付方式':'zffs','支付插件':'zfcj','支付通道':'zftd','支付健康巡检':'zfjkxj',
    '接口与对接':'jkydj','api 接口':'apijk','api配置':'apipz','api密钥管理':'apimsgl','rsa密钥管理':'rsamsgl','api请求日志':'apiqqrz','站点对接':'zddj','对接站点管理':'djzdgl','通用批量对接':'typldj','商品初始化工具':'spcshgj','克隆站点':'klzd','价格监控':'jgjk','订单状态监控':'ddztjk','自动同步设置':'zdtbsz','自动补单设置':'zdbdsz','对接日志':'djlz',
    '通知中心':'tzzx','统一通知设置':'tytzsz','批量通知中心':'pltz','短信插件':'dxcj','短信通道':'dxtd','短信模板':'dxmb','短信发送日志':'dxfsrz','邮件模板':'yjmb','安全配置':'aqpz','邮箱黑名单':'yxhmd','邮件发送日志':'yjfsrz','站内通知':'zntz',
    '客服与工单':'kfygd','客服系统设置':'kfxtsz','ai 客服助手设置':'aikfzs','客服工作台':'kfgzt','工单列表':'gd lb','网盘失效':'wpsx',
    '数据中心':'sjzx','经营数据看板':'jysjkb','消息通知中心':'xxtzzx','库存告急':'kcgj',
    '营销工具':'yxgj','每日签到设置':'mrqdsz','推广链接设置':'tgljsz','抽奖商品设置':'cjsp sz','充值返利设置':'czflsz','优惠券管理':'yhqgl','优惠券发放规则':'yhqffgz','用户优惠券管理':'yhyhqgl','防红接口设置':'fhjtsz','数据迁移':'sjqy',
    '内容与素材':'nrysc','文章列表':'wzlb','常见问题':'cjwt','本地图片管理':'bdtpgl',
    '安全审计':'aqsj','安全中心':'aqzx','操作与登录审计':'czydlsj','员工管理':'yggl','ip黑名单':'iphmd',
    'ai智能':'ai','ai助手':'aizs','ai设置':'aisz','ai操作记录':'aiczjl',
    '网站美化':'wzmh','前台美化':'qtmh','鼠标美化':'sbmh','字体美化':'ztmh','背景美化':'bjmh',
    '系统设置':'xtsz','网站信息配置':'wzxxpz','网站公告配置':'wzggpz','微信提醒配置':'wxtxpz','支付接口配置':'zfjtpz','首页模板设置':'symbsz','快捷登录配置':'kjdlpz','分站相关配置':'fzxgpz','验证与ip配置':'yzyippz','防cc攻击设置':'fccgzsz','logo与背景设置':'logoybjpz','计划任务设置':'jhrwsz','系统数据清理':'xtsjql','客服系统设置':'kfxtsz','域名落地页':'ymldy','防墙引导页':'fqy dy','检查版本更新':'jcbbgx','新版音乐系统':'xinyinyuext','音乐系统':'yinyuext',
    '帮助与文档':'bzywd','关于程序':'gycx','开发文档':'kfwd'
  };
  function matchKw(text,kw){
    var t=text.toLowerCase().replace(/\s+/g,'');
    if(t.indexOf(kw)>-1) return true;
    // 拼音首字母：把菜单中文转成拼音首字母串再匹配
    var py='';
    for(var i=0;i<text.length;i++){
      var ch=text[i];
      var key=pyMap[ch];
      if(key){py+=key.charAt(0);}
      else if(/[a-zA-Z0-9]/.test(ch)){py+=ch.toLowerCase();}
    }
    if(py.indexOf(kw)>-1) return true;
    // 完整拼音词组匹配
    for(var k in pyMap){ if(pyMap[k].toLowerCase().indexOf(kw)>-1 && text.indexOf(k)>-1) return true; }
    return false;
  }
  var tip=document.createElement('div');tip.id='navNoResult';tip.textContent='没有匹配的菜单';nav.parentNode.insertBefore(tip,nav.nextSibling);
  input.addEventListener('input',function(){
    var kw=this.value.trim().toLowerCase(),shown=0;
    topLis.forEach(function(li){
      var a=li.querySelector(':scope > a');
      var groupName=((a&&a.textContent)||'').trim();
      var groupMatch=!kw||matchKw(groupName,kw);
      var sub=li.querySelector(':scope > ul');
      var subLis=sub?Array.prototype.slice.call(sub.children):[];
      var childMatches=0;
      subLis.forEach(function(sli){
        var st=(sli.textContent||'').trim();
        var sm=!!kw&&matchKw(st,kw);
        sli.classList.toggle('nav-hidden',!!kw&&!sm);
        if(sm)childMatches++;
      });
      var visible=!kw||groupMatch||childMatches>0;
      li.classList.toggle('nav-hidden',!visible);
      if(visible)shown++;
      if(kw&&childMatches>0&&sub){ li.classList.add('open'); }
    });
    tip.style.display=(kw&&shown===0)?'block':'none';
  });

    // 徽标数据更新时间提示
  var sidebar=document.getElementById('sidebar');
  if(sidebar){
    var fresh=document.createElement('div');fresh.id='navFreshTip';
    var now=new Date();
    fresh.textContent='数据更新于 '+now.getHours().toString().padStart(2,'0')+':'+now.getMinutes().toString().padStart(2,'0');
    var navUl=sidebar.querySelector('ul.sidebar-nav');
    if(navUl&&navUl.parentNode){ navUl.parentNode.insertBefore(fresh,navUl.nextSibling); }
  }
});
</script>
<script>
// 敏感操作二次校验：删除/清空类 confirm 需输入"确认"
(function(){
  var _confirm = window.confirm;
  var sensitive = /删除|清空|清库|不可恢复|立即失效|永久|移除全部|撤销/;
  window.confirm = function(msg){
    msg = String(msg).replace(/<br\s*\/?>/gi,'\n').replace(/<[^>]+>/g,'');
    if(!sensitive.test(msg)) return _confirm(msg);
    // 用 layer 输入框做二次确认（layer 未加载时降级为原生 confirm 两次）
    if(typeof layer !== 'undefined' && layer.prompt){
      var result = false;
      // 同步返回值无法直接得到，使用 prompt 回调 + 临时拦截：这里用原生 prompt 保证同步语义
      var ans = window.prompt('【敏感操作二次确认】\n' + msg + '\n\n请输入“确认”二字以继续：');
      return ans === '确认';
    }
    if(!_confirm('【敏感操作】' + msg + '\n\n确定要继续吗？')) return false;
    return _confirm('请再次确认：输入提示中的操作不可恢复，确定继续？');
  };
})();
</script>
  </head>
<body<?php if(basename($_SERVER['SCRIPT_NAME'])=='login.php') echo ' class="login-page"'; ?>>
<?php

?>
<div class="admin-bg-img"></div>
<?php if($islogin==1){?> 
    <?php if(($conf['chat_sound'] ?? 1) == 1){ ?>
    <audio id="global-chat-notification" preload="auto" style="display:none;">
        <source src="/template/default/chat/kefu.wav" type="audio/wav">
   </audio>
    <?php } ?>
    <script>
    var globalChatLastUnread = 0;
    var globalChatPollingTimer = null;
    var chatSoundEnabled = <?php echo ($conf['chat_sound'] ?? 1); ?>;
    var lastSoundPlayTime = 0;
    var isFirstLoad = true;
    
    function checkGlobalChatMessages() {
        $.get('ajax.php?act=chat_session_list', function(res) {
            if(res.code === 0) {
                var totalUnread = 0;
                res.data.forEach(function(item) {
                    totalUnread += parseInt(item.unread || 0);
                });
                
                var now = Date.now();
                
                // 首次加载时不播放声音，只记录当前未读数
                if(isFirstLoad) {
                    globalChatLastUnread = totalUnread;
                    isFirstLoad = false;
                    return;
                }
                
                // 只有当未读消息严格增加，且距离上次播放超过3秒时才播放
                if(totalUnread > globalChatLastUnread && chatSoundEnabled == 1 && (now - lastSoundPlayTime > 3000)) {
                    var audio = document.getElementById('global-chat-notification');
                    if(audio) {
                        audio.currentTime = 0;
                        audio.play().catch(function(error) {
                            console.log('音频播放失败:', error);
                        });
                        lastSoundPlayTime = now;
                    }
                }
                
                globalChatLastUnread = totalUnread;
            }
        },'json');
    }
    
    function startGlobalChatPolling() {
        if(globalChatPollingTimer) clearInterval(globalChatPollingTimer);
        globalChatPollingTimer = setInterval(checkGlobalChatMessages, 5000);
    }
    
    $(document).ready(function() {
        startGlobalChatPolling();
    });
    </script>

<!-- 全局自动更新检测 & 弹窗 -->
<script>
(function(){
    'use strict';
    var UPD_API = './update_api.php';
    var updChecked = false;
    var updDataCache = null;
    var CH = { preview:'预览版', beta:'Beta版', rc:'公测版', stable:'正式版' };

    // 页面加载后延迟检测（避免影响页面加载速度）
    $(function(){
        setTimeout(checkGlobalUpdate, 2000);
    });

    function checkGlobalUpdate() {
        if(updChecked) return;
        updChecked = true;
        $.ajax({
            url: UPD_API,
            type: 'POST',
            data: {act: 'check'},
            dataType: 'json',
            timeout: 15000,
            success: function(res) {
                if(res.code === 0 && res.data && res.data.has_update) {
                    updDataCache = res.data;
                    handleGlobalUpdate(res.data);
                }
            },
            error: function() { console.log('[Update] 检测失败'); }
        });
    }

    function handleGlobalUpdate(data) {
        var type = data.update_type;

        // 自动静默升级（定向自动 / 常规自动）
        if(type === 'direct_auto' || type === 'optional_auto') {
            doSilentUpgrade(data);
            return;
        }

        // 强制更新 / 手动更新 - 弹出模态框
        showUpdateModal(data);
    }

    function doSilentUpgrade(data) {
        var pkg = data.direct_package || data.regular_package;
        var update_type = data.update_type;
        if(!pkg) return;

        // 显示一个轻量提示
        if(typeof layer !== 'undefined') {
            layer.msg('检测到系统更新，正在静默升级...', {icon: 16, time: 0, shade: 0.1});
        }

        $.ajax({
            url: UPD_API,
            type: 'POST',
            data: {
                act: 'update',
                update_type: update_type,
                package: JSON.stringify(pkg)
            },
            dataType: 'json',
            timeout: 120000,
            success: function(res) {
                layer.closeAll();
                if(res.code === 1) {
                    layer.msg('系统已自动升级完成，页面即将刷新', {icon: 1, time: 2000});
                    setTimeout(function(){ location.reload(); }, 2000);
                } else {
                    layer.msg('自动升级失败: ' + res.msg, {icon: 2, time: 3000});
                    // 失败后弹出手动确认框
                    showUpdateModal(data);
                }
            },
            error: function() {
                layer.closeAll();
                console.log('[Update] 静默升级请求失败');
                showUpdateModal(data);
            }
        });
    }

    function showUpdateModal(data) {
        var type = data.update_type;
        var pkg = data.direct_package || data.regular_package;
        if(!pkg) return;

        // 修复：获取正确的通道名称
        var pkgChannel = pkg.channel || pkg.channel_name || 'stable';
        var pkgChannelLabel = CH[pkgChannel] || pkgChannel;
        var title, btnText, showCancel, isForce;

        if(type === 'force') {
            title = '【强制更新】' + (pkg.title || pkg.new_version || '系统更新') + ' [' + pkgChannelLabel + ']';
            btnText = '立即更新';
            showCancel = false;
            isForce = true;
        } else if(type === 'direct_manual') {
            title = '【定向推送】' + (pkg.title || '专项补丁') + ' [' + pkgChannelLabel + ']';
            btnText = '确认升级';
            showCancel = true;
            isForce = false;
        } else {
            title = '【发现新版本】' + (pkg.title || pkg.new_version || '系统更新') + ' [' + pkgChannelLabel + ']';
            btnText = '立即升级';
            showCancel = true;
            isForce = false;
        }

        // 构建更新内容：显示所有中间版本
        var content = '';
        var versionList = data.regular_package ? data.regular_package.version_list : [];
        if(versionList && versionList.length > 1) {
            content += '<div style="margin-bottom:12px;font-size:14px;color:#334155;"><i class="fa fa-info-circle" style="color:#6366f1;"></i> <strong>本次将跨越 ' + versionList.length + ' 个版本升级：</strong></div>';
            versionList.forEach(function(v, idx) {
                content += '<div style="margin-bottom:10px;padding:12px;background:#f8fafc;border-radius:8px;border-left:3px solid #6366f1;">';
                content += '<div style="font-weight:600;color:#1e293b;margin-bottom:6px;font-size:14px;">' + (idx+1) + '. ' + escHtml(v.new_version) + ' <span style="color:#6366f1;">' + escHtml(v.title || '版本更新') + '</span></div>';
                if(v.content) {
                    var logs = v.content.split('\n');
                    content += '<ul style="margin:0;padding-left:18px;font-size:13px;color:#64748b;line-height:1.8;">';
                    logs.forEach(function(log) {
                        if(log.trim()) content += '<li>' + escHtml(log.trim()) + '</li>';
                    });
                    content += '</ul>';
                }
                content += '</div>';
            });
        } else {
            // 单个版本或定向补丁
            var rawContent = pkg.content || pkg.title || '系统更新';
            var logs = rawContent.split('\n');
            content += '<ul style="margin:0;padding-left:18px;font-size:14px;color:#475569;line-height:1.8;">';
            logs.forEach(function(log) {
                if(log.trim()) content += '<li>' + escHtml(log.trim()) + '</li>';
            });
            content += '</ul>';
        }

        var btns = [btnText];
        if(showCancel) btns.push('稍后');

        var winW = $(window).width();
        var winH = $(window).height();
        var modalW = winW > 768 ? '560px' : (winW > 480 ? '92%' : '96%');
        var contentMaxH = Math.floor(winH * 0.55);

        layer.open({
            type: 1,
            title: '<span style="font-size:15px;font-weight:600;">' + title + '</span>',
            area: [modalW, 'auto'],
            maxHeight: Math.floor(winH * 0.85),
            shade: 0.6,
            shadeClose: false,
            closeBtn: showCancel ? 1 : 0,
            resize: false,
            content: '<div style="padding:16px;max-height:' + contentMaxH + 'px;overflow-y:auto;-webkit-overflow-scrolling:touch;">' + content + '</div>',
            btn: btns,
            yes: function(index) {
                layer.close(index);
                doModalUpgrade(data);
            },
            btn2: function(index) {
                if(isForce) return false; // 强制更新不能取消
                layer.close(index);
            },
            cancel: function() {
                if(isForce) return false; // 强制更新不能关闭
            }
        });
    }

    function doModalUpgrade(data) {
        var pkg = data.direct_package || data.regular_package;
        var update_type = data.update_type;
        if(!pkg) return;

        layer.msg('正在升级中，请勿关闭或刷新页面...', {icon: 16, time: 0, shade: 0.3});

        $.ajax({
            url: UPD_API,
            type: 'POST',
            data: {
                act: 'update',
                update_type: update_type,
                package: JSON.stringify(pkg)
            },
            dataType: 'json',
            timeout: 120000,
            success: function(res) {
                layer.closeAll();
                if(res.code === 1) {
                    layer.msg('升级成功！页面即将刷新', {icon: 1, time: 2000});
                    setTimeout(function(){ location.reload(); }, 2000);
                } else {
                    layer.alert('升级失败：' + (res.msg || '未知错误'), {icon: 2, title: '升级失败'});
                }
            },
            error: function() {
                layer.closeAll();
                layer.alert('升级请求超时或网络异常，请重试', {icon: 2, title: '升级失败'});
            }
        });
    }

    function escHtml(text) {
        if(!text) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(text));
        return div.innerHTML;
    }
})();
</script>
<div class="bg"></div>
<div id="root">
    <div id="page-wrapper">
        <div id="page-container" class="header-fixed-top sidebar-visible-lg-full enable-cookies">
<div id="sidebar-alt" tabindex="-1" aria-hidden="true">
<a href="javascript:void(0)" id="sidebar-alt-close" onclick="App.sidebar('toggle-sidebar-alt');"><i class="fa fa-times"></i></a>
<div class="slimScrollDiv" style="position: relative; overflow: hidden; width: auto; height: 888px;"><div id="sidebar-scroll-alt" style="overflow: hidden; width: auto; height: 888px;">
<div class="sidebar-content">
<div class="sidebar-section">
<style>
h4{font-family:"微软雅黑",Georgia,Serif;}
.themed-background-neumorphic { background-color: #e0e5ec !important; }
.themed-background-dark-neumorphic { background-color: #374249 !important; }
#sidebar-scroll-alt .sidebar-content .sidebar-section .sidebar-themes {
    opacity: 1 !important;
}
#sidebar-scroll-alt .sidebar-content .sidebar-section .sidebar-themes li:hover,
#sidebar-scroll-alt .sidebar-content .sidebar-section .sidebar-themes li.active {
    opacity: 1 !important;
    transform: scale(1.05) !important;
    transition: all 0.3s ease !important;
}
#sidebar-scroll-alt .sidebar-content .sidebar-section .sidebar-themes li {
    opacity: 1;
    transition: all 0.3s ease;
}
.nav.navbar-nav-custom > li {
    display: flex;
    align-items: center;
    height: 100%;
}
.nav.navbar-nav-custom > li > a {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    padding-top: 0;
    padding-bottom: 0;
}
.nav.navbar-nav-custom .fa-wrench {
    vertical-align: middle;
    line-height: 1;
}
</style>
<h4 class="text-light">框架变色</h4>
<br>
<ul class="sidebar-themes clearfix">
<li class="">
<a href="javascript:void(0)" class="themed-background-default" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/themes-2.2.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-default"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-classy" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/classy-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-classy"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-social" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/social-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-social"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-flat" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/flat-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-flat"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-amethyst" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/amethyst-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-amethyst"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-creme" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/creme-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-creme"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-passion" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/passion-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-passion"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-neumorphic" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/neumorphic-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="" data-original-title="">
<span class="section-side themed-background-dark-neumorphic"></span>
<span class="section-content"></span>
</a>
<br>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-classy" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/classy-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-social" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/social-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-flat" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/flat-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-amethyst" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/amethyst-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-creme" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/creme-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-passion" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/passion-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-neumorphic" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/neumorphic-2.4.css" data-theme-navbar="navbar-inverse" data-theme-sidebar="sidebar-light" data-original-title="">
<span class="section-side"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-classy" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/classy-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-classy"></span>
<span class="section-content"></span>
</a>
<br>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-social" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/social-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-social"></span>
<span class="section-content"></span>
</a>
</li>
<li>
<a href="javascript:void(0)" class="themed-background-flat" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/flat-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-flat"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-amethyst" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/amethyst-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-amethyst"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-creme" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/creme-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-creme"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-passion" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/passion-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-passion"></span>
<span class="section-content"></span>
</a>
</li>
<li class="">
<a href="javascript:void(0)" class="themed-background-neumorphic" data-toggle="tooltip" title="" data-theme="../assets/appui/css/themes/neumorphic-2.4.css" data-theme-navbar="navbar-default" data-theme-sidebar="" data-original-title="">
<span class="section-header"></span>
<span class="section-side themed-background-dark-neumorphic"></span>
<span class="section-content"></span>
</a>
</li>
</ul>
</div>
</div>
</div><div class="slimScrollBar" style="background: rgb(187, 187, 187); width: 3px; position: absolute; top: 0px; opacity: 0.4; display: none; border-radius: 7px; z-index: 99; right: 1px; height: 888px;"></div><div class="slimScrollRail" style="width: 3px; height: 100%; position: absolute; top: 0px; display: none; border-radius: 7px; background: rgb(51, 51, 51); opacity: 1; z-index: 90; right: 1px;"></div></div>
</div>
            <div id="sidebar">
                <div id="sidebar-brand" class="themed-background">
				<a href="./" class="sidebar-title">
                    <i class="fa fa-cube"></i> <span class="sidebar-nav-mini-hide">管理后台</span>
                </a>
				</div>
                <div id="sidebar-scroll">
                    <div class="sidebar-content">
<div id="navSearchWrap"><input id="navSearch" type="text" placeholder="搜索菜单..." autocomplete="off"><i class="fa fa-search"></i></div>
<ul class="sidebar-nav">
<li class="<?php echo checkIfActive('index,overview')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-home sidebar-nav-icon" style="color:#3b82f6"></i><span class="sidebar-nav-mini-hide">控制台</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('index,')?>" href="./">后台首页</a></li>
	<li><a class="<?php echo checkIfActive('overview')?>" href="./overview.php">系统概况</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('list,export,payorder,refund_audit,query,export_center')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-list sidebar-nav-icon" style="color:#ef4444"></i><span class="sidebar-nav-mini-hide">订单管理</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('list,export')?>" href="./list.php">订单列表</a></li>
	<li><a class="<?php echo checkIfActive('payorder')?>" href="./payorder.php">支付订单</a></li>
	<li><a class="<?php echo checkIfActive('refund_audit')?>" href="./refund_audit.php">退款审核<?php $pendingRefundCount = get_cached_count('pending_refund', 'pre_refund_requests', 'status=0'); if($pendingRefundCount > 0) echo '<span class="label label-danger">'.$pendingRefundCount.'</span>'; ?></a></li>
	<li><a class="<?php echo checkIfActive('query')?>" href="./query.php">新版订单查询</a></li>
	<li><a class="<?php echo checkIfActive('export_center')?>" href="./export_center.php">数据导出中心</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('classlist,shoplist,shopedit,shoprank,price,region_price,shopnoo,seckill,toollogs,cardlist')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-shopping-cart sidebar-nav-icon" style="color:#f97316"></i><span class="sidebar-nav-mini-hide">商品管理</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('classlist')?>" href="./classlist.php">分类列表</a></li>
	<li><a class="<?php echo checkIfActive('shoplist,shopedit,shoprank')?>" href="./shoplist.php">商品列表</a></li>
	<li><a class="<?php echo checkIfActive('price')?>" href="./price.php">加价模板</a></li>
	<li><a class="<?php echo checkIfActive('region_price')?>" href="./region_price.php">指定地区加价</a></li>
	<li><a class="<?php echo checkIfActive('shopnoo')?>" href="./shopnoo.php">商品介绍替换</a></li>
	<li><a class="<?php echo checkIfActive('seckill')?>" href="./seckill.php">秒杀商品管理</a></li>
	<li><a class="<?php echo checkIfActive('toollogs')?>" href="./toollogs.php">商品动态</a></li>
	<li><a class="<?php echo checkIfActive('cardlist')?>" href="./cardlist.php">兑换卡密</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('fakalist,fakakms')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-th sidebar-nav-icon" style="color:#eab308"></i><span class="sidebar-nav-mini-hide">发卡管理</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('fakalist')?>" href="./fakalist.php">库存管理</a></li>
	<li><a class="<?php echo checkIfActive('fakakms')?>" href="./fakakms.php?my=add">添加卡密</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('sitelist,siteprice,mj,userlist,record,tixian,transfer_config,kmlist,rank,sitetask,sitetaskedit,sitetask-check')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-sitemap sidebar-nav-icon" style="color:#3b82f6"></i><span class="sidebar-nav-mini-hide">客户与分站</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('1,siteprice')?>" href="./sitelist.php?mod=1">分站列表</a></li>
	<li><a class="<?php echo checkIfActive('mj')?>" href="./sitelist.php?mod=mj">密价用户</a></li>
	<li><a class="<?php echo checkIfActive('userlist')?>" href="./userlist.php">用户列表</a></li>
	<li><a class="<?php echo checkIfActive('record')?>" href="./record.php">收支明细</a></li>
	<?php if($conf['fenzhan_tixian']==1){?>	<li><a class="<?php echo checkIfActive('tixian')?>" href="./tixian.php">余额提现</a></li>
	<?php }?>
	<li><a class="<?php echo checkIfActive('transfer_config')?>" href="./transfer_config.php">用户转账设置</a></li>
	<li><a class="<?php echo checkIfActive('kmlist')?>" href="./kmlist.php">加款卡密</a></li>
	<li><a class="<?php echo checkIfActive('rank')?>" href="./rank.php">分站排行</a></li>
	<li><a class="<?php echo checkIfActive('sitetask,sitetaskedit')?>" href="./sitetask.php">站点任务管理</a></li>
	<li><a class="<?php echo checkIfActive('sitetask-check')?>" href="./sitetask-check.php">任务审核<?php $pendingTaskCount = get_cached_count('pending_sitetask', 'pre_sitetask_log', 'status=0'); if($pendingTaskCount > 0) echo '<span class="label label-danger">'.$pendingTaskCount.'</span>'; ?></a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('suplist,suptixian,suprecord,supshoplist,supshoplist2,suprank,sup,supreport')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-truck sidebar-nav-icon" style="color:#0891b2"></i><span class="sidebar-nav-mini-hide">供货管理</span> <span class="label label-danger"><?php echo $count3?></span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('sup')?>" href="./set.php?mod=sup">供货商相关配置</a></li>
	<li><a class="<?php echo checkIfActive('suplist,siteprice')?>" href="./suplist.php">供货商列表</a></li>
	<li><a class="<?php echo checkIfActive('supshoplist2')?>" href="./supshoplist2.php">商品列表</a></li>
	<li><a class="<?php echo checkIfActive('supshoplist')?>" href="./supshoplist.php">审核商品<span class="label label-danger"><?php echo $count3?></span></a></li>
	<li><a class="<?php echo checkIfActive('suprecord')?>" href="./suprecord.php">收支明细</a></li>
	<li><a class="<?php echo checkIfActive('suptixian')?>" href="./suptixian.php">余额提现</a></li>
	<li><a class="<?php echo checkIfActive('suprank')?>" href="./suprank.php">收益排行</a></li>
	<li><a class="<?php echo checkIfActive('supreport')?>" href="./supreport.php">举报处理</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('pay_type,pay_plugin,pay_channel,payhealth')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-credit-card sidebar-nav-icon" style="color:#22c55e"></i><span class="sidebar-nav-mini-hide">支付管理</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('pay_type')?>" href="./pay_type.php">支付方式</a></li>
	<li><a class="<?php echo checkIfActive('pay_plugin')?>" href="./pay_plugin.php">支付插件</a></li>
	<li><a class="<?php echo checkIfActive('pay_channel')?>" href="./pay_channel.php">支付通道</a></li>
	<li><a class="<?php echo checkIfActive('payhealth')?>" href="./payhealth.php">支付健康巡检</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('api_config,api_keys,api_rsa,api_logs,shequlist,batchgoods,batch_tool,clone,cloneset,pricejk,orderjk,cx-synchronization,set_autoreorder,log')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-plug sidebar-nav-icon" style="color:#8b5cf6"></i><span class="sidebar-nav-mini-hide">接口与对接</span></a>
	<ul>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— API 接口 —</li>
	<li><a class="<?php echo checkIfActive('api_config')?>" href="./api_config.php">API配置</a></li>
	<li><a class="<?php echo checkIfActive('api_keys')?>" href="./api_keys.php">API密钥管理</a></li>
	<li><a class="<?php echo checkIfActive('api_rsa')?>" href="./api_rsa.php">RSA密钥管理</a></li>
	<li><a class="<?php echo checkIfActive('api_logs')?>" href="./api_logs.php">API请求日志</a></li>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 站点对接 —</li>
	<li><a class="<?php echo checkIfActive('shequlist')?>" href="./shequlist.php">对接站点管理</a></li>
	<li><a class="<?php echo checkIfActive('batchgoods')?>" href="./batchgoods.php">通用批量对接</a></li>
	<li><a class="<?php echo checkIfActive('batch_tool')?>" href="./batch_tool.php">商品初始化工具</a></li>
	<li><a class="<?php echo checkIfActive('clone,cloneset')?>" href="./clone.php">克隆站点</a></li>
	<li><a class="<?php echo checkIfActive('pricejk')?>" href="./pricejk.php">价格监控</a></li>
	<li><a class="<?php echo checkIfActive('orderjk')?>" href="./orderjk.php">订单状态监控</a></li>
	<li><a class="<?php echo checkIfActive('cx-synchronization')?>" href="./cx-synchronization.php">自动同步设置</a></li>
	<li><a class="<?php echo checkIfActive('set_autoreorder')?>" href="./set_autoreorder.php">自动补单设置</a></li>
	<li><a class="<?php echo checkIfActive('log')?>" href="./log.php">对接日志</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('notify,notify_batch,sms_plugin,sms_channel,sms_template,sms_log,mail-template,mail-security,mail-blacklist,mail-log,message')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-bell sidebar-nav-icon" style="color:#f59e0b"></i><span class="sidebar-nav-mini-hide">通知中心</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('notify')?>" href="./notify.php">统一通知设置</a></li>
	<li><a class="<?php echo checkIfActive('notify_batch')?>" href="./notify_batch.php">批量通知中心</a></li>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 短信 —</li>
	<li><a class="<?php echo checkIfActive('sms_plugin')?>" href="./sms_plugin.php">短信插件</a></li>
	<li><a class="<?php echo checkIfActive('sms_channel')?>" href="./sms_channel.php">短信通道</a></li>
	<li><a class="<?php echo checkIfActive('sms_template')?>" href="./sms_template.php">短信模板</a></li>
	<li><a class="<?php echo checkIfActive('sms_log')?>" href="./sms_log.php">短信发送日志</a></li>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 邮件 —</li>
	<li><a class="<?php echo checkIfActive('mail-template')?>" href="./mail-template.php">邮件模板</a></li>
	<li><a class="<?php echo checkIfActive('mail-security')?>" href="./mail-security.php">安全配置</a></li>
	<li><a class="<?php echo checkIfActive('mail-blacklist')?>" href="./mail-blacklist.php">邮箱黑名单</a></li>
	<li><a class="<?php echo checkIfActive('mail-log')?>" href="./mail-log.php">邮件发送日志</a></li>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 站内 —</li>
	<li><a class="<?php echo checkIfActive('message')?>" href="./message.php">站内通知</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('chatwork,chat_ai_set,chat,workorder,workorder2')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-comments sidebar-nav-icon" style="color:#0ea5e9"></i><span class="sidebar-nav-mini-hide">客服与工单</span></a>
	<ul>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 客服系统 —</li>
	<li><a class="<?php echo checkIfActive('chatwork')?>" href="./chatwork.php">客服工作台</a></li>
	<li><a class="<?php echo checkIfActive('chat')?>" href="./set.php?mod=chat">客服系统设置</a></li>
	<li><a class="<?php echo checkIfActive('chat_ai_set')?>" href="./chat_ai_set.php">AI 客服助手设置</a></li>
	<li style="padding:6px 15px 3px;color:#aaa;font-size:11px;border-top:1px solid #eee">— 工单 —</li>
	<li><a class="<?php echo checkIfActive('workorder')?>" href="./workorder.php">工单列表<span class="label label-danger"><?php echo $count2?></span></a></li>
	<li><a class="<?php echo checkIfActive('workorder2')?>" href="./workorder2.php">网盘失效<span class="label label-danger"><?php echo $count_cloud?></span></a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('dashboard,notifications,stock_notice')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-bar-chart sidebar-nav-icon" style="color:#0ea5e9"></i><span class="sidebar-nav-mini-hide">数据中心</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('dashboard')?>" href="./dashboard.php">经营数据看板</a></li>
	<li><a class="<?php echo checkIfActive('notifications')?>" href="./notifications.php">消息通知中心</a></li>
	<li><a class="<?php echo checkIfActive('stock_notice')?>" href="./stock_notice.php">库存告急<span class="label label-danger"><?php echo $count?></span></a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('qiandao,invite,invitelog,choujiang,rebaterecharge,coupons,coupon_rules,user_coupons,dwz,datamove')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-cogs sidebar-nav-icon" style="color:#d97706"></i><span class="sidebar-nav-mini-hide">营销工具</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('qiandao')?>" href="./set.php?mod=qiandao">每日签到设置</a></li>
	<li><a class="<?php echo checkIfActive('invite,invitelog')?>" href="./set.php?mod=invite">推广链接设置</a></li>
	<li><a class="<?php echo checkIfActive('choujiang')?>" href="./choujiang.php">抽奖商品设置</a></li>
	<li><a class="<?php echo checkIfActive('rebaterecharge')?>" href="./set.php?mod=rebaterecharge">充值返利设置</a></li>
	<li><a class="<?php echo checkIfActive('coupons')?>" href="./coupons.php">优惠券管理</a></li>
	<li><a class="<?php echo checkIfActive('coupon_rules')?>" href="./coupon_rules.php">优惠券发放规则</a></li>
	<li><a class="<?php echo checkIfActive('user_coupons')?>" href="./user_coupons.php">用户优惠券管理</a></li>
	<li><a class="<?php echo checkIfActive('dwz')?>" href="./set.php?mod=dwz">防红接口设置</a></li>
	<li><a class="<?php echo checkIfActive('datamove')?>" href="./datamove.php">数据迁移</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('article,rewrite,faq,images')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-file-text sidebar-nav-icon" style="color:#7c3aed"></i><span class="sidebar-nav-mini-hide">内容与素材</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('article,rewrite')?>" href="./article.php">文章列表</a></li>
	<li><a class="<?php echo checkIfActive('faq')?>" href="./faq.php">常见问题</a></li>
	<li><a class="<?php echo checkIfActive('images')?>" href="./images.php">本地图片管理</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('audit,account,ips,security')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-shield sidebar-nav-icon" style="color:#dc2626"></i><span class="sidebar-nav-mini-hide">安全审计</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('security')?>" href="./security.php">安全中心</a></li>
	<li><a class="<?php echo checkIfActive('audit')?>" href="./audit.php">操作与登录审计</a></li>
	<li><a class="<?php echo checkIfActive('account')?>" href="./account.php">员工管理</a></li>
	<li><a class="<?php echo checkIfActive('ips')?>" href="./ips.php">IP黑名单</a></li>
	</ul>
</li>
<li class="<?php echo basename($_SERVER['SCRIPT_NAME'])=='ai_chat.php' || basename($_SERVER['SCRIPT_NAME'])=='ai_config.php' || basename($_SERVER['SCRIPT_NAME'])=='ai_audit.php'?'active':''?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><svg t="1749443166950" class="sidebar-nav-icon" viewBox="0 0 1391 1024" version="1.1" xmlns="http://www.w3.org/2000/svg" width="14" height="14"><path d="M1382.12555807 63.45623157c-14.73053987-7.36694577-21.0903122 6.67482826-29.69569586 13.81050954-2.93270133 2.3025895-5.43639037 5.2956207-7.94007938 8.05738747-21.52435201 23.478369-46.67184703 38.90270222-79.56167359 37.06096578-48.0527304-2.76176674-89.0854117 12.66089063-125.34197943 50.18270947-7.71049077-46.26964801-33.3205147-73.89234293-72.3086842-91.61758983-20.43003543-9.20700638-41.0326813-18.41568859-55.33420887-38.44352498-9.95442626-14.27136261-12.66089063-30.15487307-17.66659288-45.80711909-3.16564161-9.43827083-6.33128325-19.10613027-16.97615117-20.71827809-11.59673901-1.84173644-16.11477489 8.05738745-20.66129987 16.34436353-18.12744594 33.83834596-25.17765995 71.1305762-24.45872917 108.88198365 1.55516963 84.94276158 36.71742076 152.6194535 106.52409176 200.73083796 7.94175522 5.52353348 9.98459118 11.04874282 7.48090216 19.10445442-4.74762451 16.57395213-10.44544426 32.68872704-15.42265737 49.2626792-3.16731744 10.58956558-7.91326613 12.89047925-19.04915208 8.28697605-38.29940365-16.34436352-71.39032974-40.51485003-100.65366161-69.74801697-49.63471329-49.03309056-94.5234779-103.12886155-150.48947443-145.4837722a661.8118183 661.8118183 0 0 0-39.90987567-27.85395942c-57.11729129-56.62794912 7.48090217-103.12718572 22.44438231-108.65239505 15.62375691-5.75479794 5.4380662-25.5513699-45.11835322-25.32178128s-96.79757829 17.49565827-155.72811695 40.51485003c-8.63052108 3.45220843-17.69675779 5.98438656-26.96074236 8.05738749-53.52096153-10.35997695-109.05459409-12.66089063-167.09359148-5.9860624-109.2556936 12.43130203-196.52953378 65.14618963-260.69536329 155.15163164-77.05798457 108.19154197-95.21559542 231.11697547-72.97231263 359.33467803 23.30743442 135.12547108 90.89698322 247.00048593 194.71628647 334.47374981 107.67371071 90.69588368 231.66329585 135.12547108 373.11837431 126.60890637 85.91977008-5.06603207 181.56605365-16.80521659 289.46935296-110.03495422 27.22049591 13.8121854 55.79338609 19.33739472 103.15735067 23.48004484 36.51464541 3.45220843 71.64840745-1.84173644 98.84041425-7.59653439 42.6146642-9.20700638 39.6501221-49.4922678 24.25595382-56.85753775-124.90961545-59.39139169-97.48802001-35.22090515-122.40592638-54.78621268 63.47538778-76.65578551 159.12167135-156.30460223 196.52953378-414.35215512 2.96286625-20.48701364 0.45917725-33.37749289 0-49.95144506-0.23126445-10.12871251 2.01267102-14.04344985 13.37982144-15.19306875 31.27767874-3.68347287 61.66381626-12.43130203 89.54626476-28.08354804 80.91239203-45.11835324 113.57095414-119.24196063 121.28312075-208.0977837 1.15129475-13.58092095-0.22958861-27.62269495-14.30152755-34.75837626M676.89467748 863.15361188c-121.02504304-97.14279917-179.75448214-129.13940867-204.01043596-127.75852533-22.67397092 1.38088338-18.588299 27.85395941-13.61108589 45.11835324 5.20847758 17.03480522 12.02742715 28.77398972 21.55116528 43.73746986 6.56254768 9.89912389 11.10907268 24.63133958-6.58768512 35.68008242-38.98984534 24.63133958-106.75368041-8.28697606-109.9176462-9.89744807-78.89972099-47.42094273-144.88047363-110.03495424-191.35122116-195.66648169-44.88708879-82.41058346-70.92780085-170.80555349-75.24473718-265.18491008-1.15129475-22.78960315 5.4380662-30.84699058 27.62437077-34.99131655a267.60145597 267.60145597 0 0 1 88.65304773-2.30091365c123.55889699 18.41736442 228.75740777 74.81404907 316.92111337 164.13072521 50.32683081 50.87147534 88.39497004 111.64375041 127.64289309 171.0351421 41.69463388 63.07151293 86.58339852 123.15334628 143.70068976 172.41434965 20.17028189 17.26439385 36.25489187 30.38613755 51.67754928 40.05399698-46.4707475 5.2956207-124.01639839 6.44523963-177.04801777-36.37052409m58.03732158-380.97298644c0-10.12871251 7.94343105-18.18609998 17.92634639-18.18609998q3.39523024 0.05865402 6.10001881 1.15129477a18.04197865 18.04197865 0 0 1 11.56824991 17.03480521 17.95483551 17.95483551 0 0 1-17.89785732 18.18609997 17.753736 17.753736 0 0 1-17.69675779-18.18609997m180.21533522 94.3793566c-11.53976081 4.83476764-23.10633489 8.97909357-34.24222086 9.43827083-17.20741563 0.92170613-36.02530325-6.21397518-46.21099397-14.96180432-15.88351045-13.58259677-27.22217175-21.17913115-31.96979625-44.88876463-2.04283596-10.12871251-0.92170613-25.78095852 0.89321705-34.75837629 4.08567191-19.33739472-0.46085308-31.7670209-13.8121854-43.04702813-10.87613241-9.20868221-24.71848271-11.74086034-39.90987566-11.74086036-5.66933063 0-10.87613241-2.5305023-14.73221569-4.60350318a15.10592564 15.10592564 0 0 1-6.56087184-21.17745534c1.5819829-3.22261982 9.29414949-11.05041866 11.10739683-12.43130199 20.62945915-11.97044896 44.42623571-8.05571162 66.40976495 0.92170611 20.40154635 8.51656469 35.79571462 24.17048652 58.03899743 46.269648 22.67397092 26.70266465 26.75964283 34.06961042 39.6501221 54.09577099 10.21585563 15.65224602 19.51000513 31.7670209 25.84128837 50.18103364 3.88289657 11.51127171-1.12280565 20.9478667-14.50262706 26.70266467" fill="#4D6BFE" p-id="1455"></path></svg><span class="sidebar-nav-mini-hide">AI智能</span></a>
	<ul>
	<li><a class="<?php echo basename($_SERVER['SCRIPT_NAME'])=='ai_chat.php'?'active':''?>" href="./ai_chat.php">AI助手</a></li>
	<li><a class="<?php echo basename($_SERVER['SCRIPT_NAME'])=='ai_config.php'?'active':''?>" href="./ai_config.php">AI设置</a></li>
	<li><a class="<?php echo basename($_SERVER['SCRIPT_NAME'])=='ai_audit.php'?'active':''?>" href="./ai_audit.php">AI操作记录</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('beautify,beautify_admin,beautify_sidebar,beautify_font,beautify_background')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-paint-brush sidebar-nav-icon" style="color:#db2777"></i><span class="sidebar-nav-mini-hide">网站美化</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('beautify')?>" href="./set.php?mod=beautify">前台美化</a></li>
	<li><a class="<?php echo checkIfActive('beautify_admin')?>" href="./set.php?mod=beautify_admin">鼠标美化</a></li>
	<li><a class="<?php echo checkIfActive('beautify_sidebar')?>" href="./set.php?mod=beautify_sidebar">后台侧边栏框架美化</a></li>
	<li><a class="<?php echo checkIfActive('beautify_font')?>" href="./set.php?mod=beautify_font">字体美化</a></li>
	<li><a class="<?php echo checkIfActive('beautify_background')?>" href="./set.php?mod=beautify_background">背景美化</a></li>
	</ul>
</li>
<?php $__hubTab = (basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '') === 'hub.php') ? (isset($_GET['tab']) ? preg_replace('/[^a-z]/', '', (string)$_GET['tab']) : 'config') : ''; ?>
<li class="<?php echo checkIfActive('hub')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-sitemap sidebar-nav-icon" style="color:#10b981"></i><span class="sidebar-nav-mini-hide">站长联动</span></a>
	<ul>
	<li class="<?php echo $__hubTab==='config'?'active':''; ?>"><a class="<?php echo $__hubTab==='config'?'active':''; ?>" href="./hub.php?tab=config">附加配置</a></li>
	<li class="<?php echo $__hubTab==='source'?'active':''; ?>"><a class="<?php echo $__hubTab==='source'?'active':''; ?>" href="./hub.php?tab=source">货源 / 支付展示</a></li>
	<li class="<?php echo $__hubTab==='chat'?'active':''; ?>"><a class="<?php echo $__hubTab==='chat'?'active':''; ?>" href="./hub.php?tab=chat">站长聊天室</a></li>
	<li class="<?php echo $__hubTab==='rank'?'active':''; ?>"><a class="<?php echo $__hubTab==='rank'?'active':''; ?>" href="./hub.php?tab=rank">营业额排行榜</a></li>
	<li class="<?php echo $__hubTab==='style'?'active':''; ?>"><a class="<?php echo $__hubTab==='style'?'active':''; ?>" href="./hub.php?tab=style">模板市场</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('site,gonggao,wxmail,pay,template,fenzhan,oauth,captcha,defend,upimg,cron,clean,epay,copygg,mailtest,set_domain_landing,set_wall_guide,update,music')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-cog sidebar-nav-icon" style="color:#64748b"></i><span class="sidebar-nav-mini-hide">系统设置</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('site')?>" href="./set.php?mod=site">网站信息配置</a></li>
	<li><a class="<?php echo checkIfActive('gonggao,copygg')?>" href="./set.php?mod=gonggao">网站公告配置</a></li>
	<li><a class="<?php echo checkIfActive('wxmail')?>" href="./set.php?mod=wxmail">微信提醒配置</a></li>
	<li><a class="<?php echo checkIfActive('pay,epay')?>" href="./set.php?mod=pay">支付接口配置</a></li>
	<li><a class="<?php echo checkIfActive('template,template2')?>" href="./set.php?mod=template">首页模板设置</a></li>
	<li><a class="<?php echo checkIfActive('oauth')?>" href="./set.php?mod=oauth">快捷登录配置</a></li>
	<li><a class="<?php echo checkIfActive('fenzhan')?>" href="./set.php?mod=fenzhan">分站相关配置</a></li>
	<li><a class="<?php echo checkIfActive('captcha')?>" href="./set.php?mod=captcha">验证与IP配置</a></li>
	<li><a class="<?php echo checkIfActive('defend')?>" href="./set.php?mod=defend">防CC攻击设置</a></li>
	<li><a class="<?php echo checkIfActive('upimg,upbgimg')?>" href="./set.php?mod=upimg">Logo与背景设置</a></li>
	<li><a class="<?php echo checkIfActive('cron')?>" href="./set.php?mod=cron">计划任务设置</a></li>
	<li><a class="<?php echo checkIfActive('clean,cleanbom')?>" href="./clean.php">系统数据清理</a></li>
	<li><a class="<?php echo checkIfActive('set_domain_landing')?>" href="./set_domain_landing.php">域名落地页</a></li>
	<li><a class="<?php echo checkIfActive('set_wall_guide')?>" href="./set_wall_guide.php">防墙引导页</a></li>
	<li><a class="<?php echo checkIfActive('update')?>" href="./update.php">检查版本更新</a></li>
	<li><a class="<?php echo checkIfActive('music')?>" href="./music.php">新版音乐系统</a></li>
	</ul>
</li>
<li class="<?php echo checkIfActive('about,devdoc')?>">
	<a href="javascript:void(0)" class="sidebar-nav-menu"><i class="fa fa-chevron-left sidebar-nav-indicator sidebar-nav-mini-hide"></i><i class="fa fa-question-circle sidebar-nav-icon" style="color:#0891b2"></i><span class="sidebar-nav-mini-hide">帮助与文档</span></a>
	<ul>
	<li><a class="<?php echo checkIfActive('about')?>" href="./about.php">关于程序</a></li>
	<li><a class="<?php echo checkIfActive('devdoc')?>" href="./devdoc.php">开发文档</a></li>
	</ul>
</li>
</ul>

                    </div>
                </div>
                <div id="sidebar-extra-info" class="sidebar-content sidebar-nav-mini-hide">
<div class="progress progress-mini push-bit">
<div class="progress-bar progress-bar-primary" role="progressbar" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" style="width: 100%"></div>
</div>
<div class="text-center" style="color:#fff;">
<small style="color:#fff;font-weight:500;"><span id="year-copy">2018</span> © <a href="#" style="color:#fff;text-decoration:none;"><?php echo $conf['sitename']?></a></small>
</div>
</div>
            </div>
            <div id="main-container">
                <header class="navbar navbar-inverse navbar-fixed-top">
<ul class="nav navbar-nav-custom">
<li>
<a href="javascript:void(0)" onclick="App.sidebar('toggle-sidebar');this.blur();">
<i class="fa fa-ellipsis-v fa-fw animation-fadeInRight" id="sidebar-toggle-mini"></i>
<i class="fa fa-bars fa-fw animation-fadeInRight" id="sidebar-toggle-full"></i>菜单
</a>
</li>
<li>
<a href="javascript:void(0)" onclick="javascript:history.go(-1);">
<i class="fa fa-reply fa-fw animation-fadeInRight"></i> 返回
</a>
</li>
<li>
<a href="./ai_chat.php">
<i class="fa fa-robot fa-fw animation-fadeInRight"></i> AI助手
</a>
</li>

<?php include __DIR__ . '/nav_ai_float.php'; ?>
</ul>
<ul class="nav navbar-nav-custom pull-right">
<li title="切换深色/浅色模式">
<a href="javascript:void(0)" id="themeToggleBtn"><i class="fa fa-moon-o"></i></a>
</li>
<li id="perfBtnLi" title="查看本页各环节耗时" style="display:none">
<a href="javascript:void(0)" id="perfBtn" style="display:inline-flex;align-items:center;gap:5px;
	padding:0 10px;height:32px;line-height:32px;margin:4px 2px;border-radius:8px;
	background:rgba(255,255,255,.14);color:#fff;font-size:12px;text-decoration:none;white-space:nowrap">
<i class="fa fa-tachometer"></i><span id="perfBtnMs">--</span>
</a>
</li>
<li>
<a href="javascript:void(0)" onclick="App.sidebar('toggle-sidebar-alt');this.blur();">
<i class="fa fa-wrench sidebar-nav-icon"></i>
</a>
</li>
<li class="dropdown">
<a href="javascript:void(0)" class="dropdown-toggle" data-toggle="dropdown">
<?php

$__avatar = !empty($conf['kfqq'])
    ? '//q2.qlogo.cn/headimg_dl?bs=qq&dst_uin='.intval($conf['kfqq']).'&src_uin='.intval($conf['kfqq']).'&fid='.intval($conf['kfqq']).'&spec=100&url_enc=0&referer=bu_interface&term_type=PC'
    : '../assets/img/user.png';
?>
<img src="<?php echo $__avatar?>" alt="avatar" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='../assets/img/user.png'">
</a>
<ul class="dropdown-menu dropdown-menu-right">
<li class="dropdown-header text-center">
<strong>管理员用户</strong>
</li>
<li>
<a href="set.php?mod=bind">
<i class="fa fa-qrcode fa-fw pull-right"></i>
扫码登录
</a>
</li>
<li>
<a href="set.php?mod=account">
<i class="fa fa-pencil-square fa-fw pull-right"></i>
密码修改
</a>
</li>
<li>
<a href="../">
<i class="fa fa-home fa-fw pull-right"></i>
网站首页
</a>
</li>
<li class="divider">
</li>
<li>
<a href="login.php?logout">
<i class="fa fa-power-off fa-fw pull-right"></i>
退出登录
</a>
</li>
</ul>
</li>
</ul>
</header>


<div id="page-content">
<div class="main-bg-img"></div>
			<div class="main pjaxmain">
				<div class="content-header">
                        <div class="row">
                            <div class="col-xs-12">
                                <div class="header-section">
                                    <h1><?php echo $title ?></h1>
                                </div>
                            </div>
                        </div>
				</div>
<div class="row">
<?php include __DIR__ . '/ai_float.php'; ?>
<?php }?>


