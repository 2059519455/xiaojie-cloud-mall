小杰云商城自助下单系统



安装说明：
上传到文件管理并解压后直接访问你的域名/install即可根据提示安装。

PHP版本要求：7.4

伪静态:
location / {
    rewrite ^/pay/([a-zA-Z0-9_]+)/([a-zA-Z0-9_]+)/?$ /pay.php?act=$1&pn=$2 last;
    try_files $uri $uri/ /index.php?$query_string;
}

本系统已全部开源，欢迎大家进行二改传播