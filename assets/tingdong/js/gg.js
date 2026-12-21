$(document).ready(function () {
  // 公告弹窗显示逻辑
  var modalCookie = $.cookie("announcement_shown");
  var isMobile =
    /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(
      navigator.userAgent
    );

  // 只在首次访问或24小时后显示
  if (!modalCookie) {
    // 延迟显示，等待页面加载完成
    setTimeout(function () {
      $("#myModal").modal("show");
      $.cookie("announcement_shown", "true", { expires: 1, path: "/" });
    }, 800);
  }

  // 公告弹窗点击关闭后的事件
  $("#myModal").on("hidden.bs.modal", function () {
    $.cookie("announcement_shown", "true", { expires: 1, path: "/" });
  });

  setTimeout(function () {
    // 确保公告弹窗不会自动重复弹出
    if ($.cookie("announcement_shown")) {
      $("#myModal").modal("hide");
    }
  }, 100);

  // 移动设备
  if (isMobile) {
    // 移动端使用localStorage保障
    if (typeof Storage !== "undefined") {
      var mobileShown = localStorage.getItem("announcement_shown_mobile");
      if (!mobileShown) {
        setTimeout(function () {
          $("#myModal").modal("show");
          localStorage.setItem("announcement_shown_mobile", "true");
          // 同时设置cookie作为双重保障
          $.cookie("announcement_shown", "true", { expires: 1, path: "/" });
        }, 1000);
      }
    }
  }
});
