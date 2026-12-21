<?php
include('../includes/common.php');
$title = '优惠券发放规则管理';
include_once('head.php');

if($islogin==1) {
    // 设置 zid，管理员默认为 0
    $zid = 0;
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    
    // 发放规则列表
    if($action == 'list') {
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $pageSize = 20;
        $start = ($page - 1) * $pageSize;
        
        // 查询所有规则，不区分zid，因为优惠券规则是全局的
        $total = $DB->getColumn("SELECT COUNT(*) FROM `pre_coupon_rules`");
        // 按券ID、场景排序，同一张券的多条规则会相邻显示（多途径发放）
        $rules = $DB->getAll("SELECT r.*, c.name as coupon_name FROM `pre_coupon_rules` r LEFT JOIN `pre_coupons` c ON r.cid = c.cid ORDER BY r.cid ASC, r.scene ASC, r.rid ASC");
        
        // 场景名称统一取自 Coupon::sceneList()，与前台领券中心、发券逻辑保持一致
        $scene_text = array();
        foreach (\lib\Coupon::sceneList() as $sid => $sinfo) {
            $scene_text[$sid] = $sinfo['name'];
        }
        
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>优惠券发放规则列表</strong></h2>
            <div style="font-size:12px;color:#888;font-weight:normal;margin-top:6px;">
                规则决定「券怎么获得」。<b>没有配置任何规则的券不会出现在领券中心</b>。<br>
                自动发放场景（签到/注册/下单/充值/推广/抽奖）：用户完成任务后自动发券；<br>
                <b>累计消费达标</b>：券出现在领券中心，用户累计消费达到门槛后手动点击领取。
            </div>
            <div class="block-options pull-right">
                <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> 添加发放规则</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-vcenter">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>场景类型</th>
                        <th>优惠券</th>
                        <th>参数配置</th>
                        <th>添加时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach($rules as $rule) {
            $params = json_decode($rule['params'], true);
            $params_text = '';
            // 用统一方法翻译规则，保证与前台展示一致
            $wayTmp = new \lib\Coupon();
            $way = $wayTmp->ruleToWay($rule);
            $params_text = $way ? $way['guide'] : '-';
            
            // 处理添加时间，确保能正确显示
            $add_time = $rule['add_time'];
            // 如果是字符串，直接显示；如果是时间戳，转换后显示
            if(!is_numeric($add_time)) {
                $add_time_display = $add_time;
            } else {
                $add_time_display = date('Y-m-d H:i:s', $add_time);
            }
            
            echo '<tr>
                <td>' . $rule['rid'] . '</td>
                <td>' . $scene_text[$rule['scene']] . '</td>
                <td>' . $rule['coupon_name'] . '</td>
                <td>' . $params_text . '</td>
                <td>' . $add_time_display . '</td>
                <td>
                    <a href="?action=edit&rid=' . $rule['rid'] . '" class="btn btn-xs btn-primary" title="编辑"><i class="fa fa-pencil"></i></a>
                    <a href="?action=delete&rid=' . $rule['rid'] . '" class="btn btn-xs btn-danger" title="删除"><i class="fa fa-times"></i></a>
                </td>
            </tr>';
        }
        
        if(empty($rules)) {
            echo '<tr><td colspan="7" class="text-center">暂无发放规则</td></tr>';
        }
        
        echo '</tbody>
            </table>
        </div>
        <div class="pull-right">';
        echo page($page, $pageSize, $total, '?page=');
        echo '</div>
    </div>
</div>';
    }
    
    // 添加规则
    elseif($action == 'add') {
        $coupons = $DB->getAll("SELECT cid, name FROM `pre_coupons` WHERE zid = ? AND active = 1 ORDER BY cid DESC", [$zid]);
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>添加优惠券发放规则</strong></h2>
        </div>
        <form action="?action=save" method="post" class="form-horizontal form-bordered">
            <div class="form-group">
                <label class="col-md-3 control-label" for="scene">场景类型</label>
                <div class="col-md-6">
                    <select id="scene" name="scene" class="form-control" required>' . implode('', array_map(function($si){ return '<option value="' . $si['id'] . '">' . htmlspecialchars($si['name']) . '</option>'; }, \lib\Coupon::sceneList())) . '</select>
                    <span class="help-block">决定这张券「怎么获得」。未配任何规则的券不出现在领券中心；选「累计消费达标」时，券会出现在领券中心，用户消费满设定金额后才能手动领取。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="cid">选择优惠券</label>
                <div class="col-md-6">
                    <select id="cid" name="cid" class="form-control" required>
                        <option value="">请选择优惠券</option>';
                        foreach($coupons as $coupon) {
                            echo '<option value="' . $coupon['cid'] . '">' . htmlspecialchars($coupon['name']) . '</option>';
                        }
                        echo '                    </select>
                </div>
            </div>
' . implode('', array_map(function($si){
                $inputs = '';
                foreach($si['params'] as $k => $label){
                    $inputs .= '<div class="form-group"><label class="col-md-3 control-label">' . htmlspecialchars($label) . '</label>'
                        . '<div class="col-md-6"><input type="text" class="form-control scene-param" name="' . $k . '" placeholder="' . htmlspecialchars($label) . '"></div></div>';
                }
                if($inputs === ''){
                    $inputs = '<div class="form-group"><div class="col-md-9 col-md-offset-3"><p class="form-control-static">该场景无需额外参数，符合条件即自动发放</p></div></div>';
                }
                return '<div class="scene-params" data-scene="' . $si['id'] . '" style="display:none;">' . $inputs . '</div>';
            }, \lib\Coupon::sceneList())) . '
            <div class="form-group form-actions">
                <div class="col-md-9 col-md-offset-3">
                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> 保存</button>
                    <button type="button" class="btn btn-default" onclick="window.location.href=\'coupon_rules.php\'">返回</button>
                </div>
            </div>
        </form>
    </div>
</div>';
    
    echo '<script>
$(function() {
    // 场景类型切换：按 data-scene 显示对应参数区，隐藏区禁用避免校验拦截
    function syncScene(v) {
        $(".scene-params").each(function() {
            var $g = $(this);
            if (String($g.data("scene")) === String(v)) {
                $g.show().find("input").prop("disabled", false);
            } else {
                $g.hide().find("input").prop("disabled", true);
            }
        });
    }
    $("#scene").change(function() { syncScene($(this).val()); });
    syncScene($("#scene").val());
});
</script>';
    }
    
    // 编辑规则
    elseif($action == 'edit') {
        $rid = intval($_GET['rid']);
        $rule = $DB->getRow("SELECT * FROM `pre_coupon_rules` WHERE rid = ?", [$rid]);
        
        if(!$rule) {
            showmsg('规则不存在', 'coupon_rules.php');
        }
        
        $params = json_decode($rule['params'], true);
        $coupons = $DB->getAll("SELECT cid, name FROM `pre_coupons` WHERE active = 1 ORDER BY cid DESC");
        
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>编辑优惠券发放规则</strong></h2>
        </div>
        <form action="?action=save" method="post" class="form-horizontal form-bordered">
            <input type="hidden" name="rid" value="' . $rule['rid'] . '">
            <div class="form-group">
                <label class="col-md-3 control-label" for="scene">场景类型</label>
                <div class="col-md-6">
                    <select id="scene" name="scene" class="form-control" required>
' . implode('', array_map(function($si) use ($rule){
                            return '<option value="' . $si['id'] . '"' . ($si['id'] == intval($rule['scene']) ? ' selected' : '') . '>' . htmlspecialchars($si['name']) . '</option>';
                        }, \lib\Coupon::sceneList())) . '</select>
                    <span class="help-block">决定这张券「怎么获得」。未配任何规则的券不出现在领券中心；选「累计消费达标」时，券会出现在领券中心，用户消费满设定金额后才能手动领取。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="cid">选择优惠券</label>
                <div class="col-md-6">
                    <select id="cid" name="cid" class="form-control" required>
                        <option value="">请选择优惠券</option>';
                        foreach($coupons as $coupon) {
                            echo '<option value="' . $coupon['cid'] . '"' . ($coupon['cid'] == $rule['cid'] ? ' selected' : '') . '>' . htmlspecialchars($coupon['name']) . '</option>';
                        }
                        echo '                    </select>
                </div>
            </div>
' . implode('', array_map(function($si) use ($rule, $params){
                $inputs = '';
                foreach($si['params'] as $k => $label){
                    $val = isset($params[$k]) ? $params[$k] : '';
                    $inputs .= '<div class="form-group"><label class="col-md-3 control-label">' . htmlspecialchars($label) . '</label>'
                        . '<div class="col-md-6"><input type="text" class="form-control scene-param" name="' . $k . '" placeholder="' . htmlspecialchars($label) . '" value="' . htmlspecialchars($val) . '"></div></div>';
                }
                if($inputs === ''){
                    $inputs = '<div class="form-group"><div class="col-md-9 col-md-offset-3"><p class="form-control-static">该场景无需额外参数，符合条件即自动发放</p></div></div>';
                }
                $show = ($si['id'] == intval($rule['scene']));
                return '<div class="scene-params" data-scene="' . $si['id'] . '" style="display:' . ($show ? 'block' : 'none') . ';">' . $inputs . '</div>';
            }, \lib\Coupon::sceneList())) . '
            <div class="form-group form-actions">
                <div class="col-md-9 col-md-offset-3">
                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> 保存</button>
                    <button type="button" class="btn btn-default" onclick="window.location.href=\'coupon_rules.php\'">返回</button>
                </div>
            </div>
        </form>
    </div>
</div>';
    
    echo '<script>
$(function() {
    // 场景类型切换：按 data-scene 显示对应参数区，隐藏区禁用避免校验拦截
    function syncScene(v) {
        $(".scene-params").each(function() {
            var $g = $(this);
            if (String($g.data("scene")) === String(v)) {
                $g.show().find("input").prop("disabled", false);
            } else {
                $g.hide().find("input").prop("disabled", true);
            }
        });
    }
    $("#scene").change(function() { syncScene($(this).val()); });
    syncScene($("#scene").val());
});
</script>';
    }
    
    // 保存规则
    elseif($action == 'save') {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $scene = intval($_POST['scene']);
            $cid = intval($_POST['cid']);
            
            // 构建参数：按场景定义收集，避免只支持签到这一种
            $params = [];
            $sceneInfo = \lib\Coupon::sceneInfo($scene);
            if ($sceneInfo && !empty($sceneInfo['params'])) {
                foreach ($sceneInfo['params'] as $key => $label) {
                    if (isset($_POST[$key]) && $_POST[$key] !== '') {
                        $params[$key] = trim($_POST[$key]);
                    }
                }
            }

            // 「累计消费达标」必须填有效金额，否则会变成人人可领的空门槛
            if ($scene == \lib\Coupon::SCENE_TOTAL_SPEND) {
                $ma = isset($params['min_amount']) ? round(floatval($params['min_amount']), 2) : 0;
                if ($ma <= 0) {
                    showmsg('累计消费金额必须大于 0', 'coupon_rules.php');
                }
                $params['min_amount'] = $ma;
            }
            $params_json = json_encode($params, JSON_UNESCAPED_UNICODE);
            
            // 使用正确的datetime格式保存时间
            $add_time = date('Y-m-d H:i:s');
            
            if(isset($_POST['rid'])) {
                // 编辑
                $rid = intval($_POST['rid']);
                $DB->exec("UPDATE `pre_coupon_rules` SET scene = ?, cid = ?, params = ?, add_time = ? WHERE rid = ?", [$scene, $cid, $params_json, $add_time, $rid]);
            } else {
                // 添加
                $DB->exec("INSERT INTO `pre_coupon_rules` (zid, scene, cid, params, add_time, active) VALUES (?, ?, ?, ?, ?, ?)", [$zid, $scene, $cid, $params_json, $add_time, 1]);
            }
            
            showmsg('规则保存成功', 'coupon_rules.php');
        } else {
            showmsg('非法请求', 'coupon_rules.php');
        }
    }
    
    // 删除规则
    elseif($action == 'delete') {
        $rid = intval($_GET['rid']);
        $DB->exec("DELETE FROM `pre_coupon_rules` WHERE rid = ?", [$rid]);
        showmsg('规则删除成功', 'coupon_rules.php');
    }
} else {
    showmsg('登录失败，可能是密码错误或者账号不存在！', 'login.php');
}

?></body>
</html>