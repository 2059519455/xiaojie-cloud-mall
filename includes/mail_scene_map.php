<?php
// 邮件场景中文名称统一映射
// 所有后台邮件相关页面共用，避免多处重复定义导致部分场景显示英文。
if (!function_exists('mail_scene_map')) {
    function mail_scene_map() {
        return array(
            'register'           => '注册验证码',
            'register_success'    => '注册成功通知',
            'login'              => '登录验证码',
            'login_alert'        => '登录安全提醒',
            'findpwd'            => '找回密码验证码',
            'findpass'           => '找回密码验证码',
            'changebind'         => '换绑邮箱验证码',
            'bind'               => '绑定邮箱验证码',
            'query'              => '订单查询验证码',
            'reset'              => '重置密码验证码',
            'order'              => '订单成功通知',
            'order_fail'         => '订单失败通知',
            'faka'               => '卡密发货通知',
            'system'             => '系统通知',
            'recharge'           => '充值成功通知',
            'refund'             => '退款成功通知',
            'workorder'          => '新工单通知',
            'workorder_reply'    => '工单回复通知',
            'workorder_feedback' => '工单反馈提醒',
            'password_change'    => '密码修改通知',
            'invite_reward'      => '邀请奖励通知',
            'daily_report'       => '每日运营报表',
            'payalert'           => '支付异常告警',
            'payrecover'         => '支付恢复通知',
            'realname'           => '实名认证通知',
            // 供货商场景
            'sup_register'       => '供货商注册成功',
            'sup_login'          => '供货商登录提醒',
            'sup_bond'           => '供货商保证金变动',
            'sup_tixian'         => '供货商提现审核结果',
            'sup_goods_audit'    => '供货商商品审核结果',
            'sup_order'          => '供货商新订单',
            'sup_recharge'       => '供货商充值到账',
            'sup_withdraw_apply' => '供货商提现申请通知',
            'sup_stock_warn'     => '供货商库存预警',
        );
    }
}

if (!function_exists('mail_scene_name')) {
    function mail_scene_name($scene) {
        $map = mail_scene_map();
        return isset($map[$scene]) ? $map[$scene] : $scene;
    }
}
