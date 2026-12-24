<?php
if(!defined('IN_CRONLITE')) exit();

// 1. 获取并验证文章ID，使用预处理防止SQL注入
$id = isset($_GET['id']) ? intval($_GET['id']) : sysmsg('文章ID不存在');

// 2. 查询当前文章数据
$currentArticle = $DB->getRow("SELECT * FROM `" . DBQZ . "_article` WHERE `id` = ? AND `active` = 1 LIMIT 1", [$id]);
if(!$currentArticle) {
    sysmsg('当前文章不存在！');
}

// 3. 查询上一篇（ID小于当前）
$prevArticle = $DB->getRow("SELECT * FROM `" . DBQZ . "_article` WHERE `id` < ? AND `active` = 1 ORDER BY `id` DESC LIMIT 1", [$id]);

// 4. 查询下一篇（ID大于当前）
$nextArticle = $DB->getRow("SELECT * FROM `" . DBQZ . "_article` WHERE `id` > ? AND `active` = 1 ORDER BY `id` ASC LIMIT 1", [$id]);

// 5. 更新阅读量（修复原逻辑错误：缺少 +1）
$DB->exec("UPDATE `" . DBQZ . "_article` SET `count` = `count` + 1 WHERE `id` = ?", [$id]);

// 调试信息保留，方便开发排查
echo "<!-- 调试: 数据库前缀=" . DBQZ . ", 文章ID=" . $id . ", 文章标题=" . $currentArticle['title'] . " -->";
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"/>
    <title><?php echo $currentArticle['title']?> - <?php echo $conf['sitename']?></title>
	<meta name="description" content="<?php echo $currentArticle['description']?>"/>
    <meta name="keywords" content="<?php echo $currentArticle['keywords']?>"/>
    <?php if(!empty($conf['favicon'])): ?>
    <link rel="icon" href="<?php echo $conf['favicon']?>" type="image/x-icon" />
    <link rel="shortcut icon" href="<?php echo $conf['favicon']?>" type="image/x-icon" />
    <?php endif; ?>
    <link href="<?php echo $cdnpublic?>twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/plugins.css">
    <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/main.css">
    <script src="<?php echo $cdnpublic?>modernizr/2.8.3/modernizr.min.js"></script>
    <!--[if lt IE 9]>
      <script src="<?php echo $cdnpublic?>html5shiv/3.7.3/html5shiv.min.js"></script>
      <script src="<?php echo $cdnpublic?>respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->
<?php echo $background_css?>
	<style>
        .article-content img {
            max-width: 100% !important;
            height: auto;
            display: block;
            margin: 20px auto;
        }
        .article-content {
            line-height: 1.8;
            font-size: 16px;
        }
        .breadcrumb {
            background-color: transparent;
            padding: 0;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<br/>
<!-- 优化栅格：确保在移动端居中且自适应 -->
<div class="container">
    <div class="row">
        <div class="col-xs-12 col-sm-10 col-md-8 col-lg-6 center-block" style="float: none;">
            <div class="block">
                <div class="block-title">
                    <h2><i class="fa fa-list"></i>&nbsp;&nbsp;<b>文章内容</b></h2>
                </div>
                <ol class="breadcrumb">
                    <li><a href="./">首页</a></li>
                    <li><a href="<?php echo article_url()?>">文章列表</a></li>
                    <li class="active"><?php echo $currentArticle['title']?></li>
                </ol>
                <div class="text-center">
                    <h3><strong><?php echo $currentArticle['title']?></strong></h3>
                    <span class="text-muted">
                        <i class="glyphicon glyphicon-time"></i>&nbsp;<?php echo $currentArticle['addtime']?>&nbsp;&nbsp;&nbsp;
                        <i class="fa fa-mouse-pointer"></i>&nbsp;<?php echo $currentArticle['count']?>
                    </span>
                </div>
                <hr/>
                <div class="article-content">
                    <?php echo $currentArticle['content']?>
                </div>

                <div style="margin: 20px 0;">
                    <p>上一篇：
                        <?php if(empty($prevArticle)): ?>
                            没有了~
                        <?php else: ?>
                            <a href="<?php echo article_url($prevArticle['id']) ?>"><?php echo $prevArticle['title'] ?></a>
                        <?php endif; ?>
                    </p>
                    <p>下一篇：
                        <?php if(empty($nextArticle)): ?>
                            没有了~
                        <?php else: ?>
                            <a href="<?php echo article_url($nextArticle['id']) ?>"><?php echo $nextArticle['title'] ?></a>
                        <?php endif; ?>
                    </p>
                </div>
                <hr>
                <div class="form-group text-center">
                    <a href="./" class="btn btn-primary btn-rounded"><i class="fa fa-home"></i>&nbsp;返回首页</a>
                    <a href="<?php echo article_url()?>" class="btn btn-info btn-rounded" style="margin-left: 10px;"><i class="fa fa-list"></i>&nbsp;返回列表</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/2.3/layer.js"></script>
</body>
</html>