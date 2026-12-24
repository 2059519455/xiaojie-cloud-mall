/* CSRF token 自动注入（渐进覆盖） */
(function(){
  if(typeof jQuery==='undefined')return;
  if(jQuery._csrfPrefilterInstalled)return;
  jQuery._csrfPrefilterInstalled=true;
  jQuery.ajaxPrefilter(function(options, original, xhr){
    try{
      var t = window.CSRF_TOKEN;
      if(!t)return;
      var m = (options.type||original.type||'GET').toUpperCase();
      if(m!=='POST')return;
      if(options.data && (options.data instanceof FormData || Object.prototype.toString.call(options.data)==='[object FormData]'))return;
      if(options.processData===false)return;
      options.data = options.data || {};
      if(typeof options.data==='string'){
        options.data += '&csrf_token='+encodeURIComponent(t);
      }else if(jQuery.isPlainObject(options.data)){
        if(!('csrf_token' in options.data)) options.data.csrf_token = t;
      }
    }catch(e){}
  });
})();
// 0.1.0
var uiLoad = uiLoad || {};

(function($, $document, uiLoad) {
	"use strict";

		var loaded = [],
		promise = false,
		deferred = $.Deferred();

				// Chain loads the given sources
		uiLoad.load = function (srcs) {
			srcs = $.isArray(srcs) ? srcs : srcs.split(/\s+/);
			if(!promise){
				promise = deferred.promise();
			}

      $.each(srcs, function(index, src) {
      	promise = promise.then( function(){
      		return src.indexOf('.css') >=0 ? loadCSS(src) : loadScript(src);
      	} );
      });
      deferred.resolve();
      return promise;
		};

				// Dynamically loads the given
		var loadScript = function (src) {
			if(loaded[src]) return loaded[src].promise();

			var deferred = $.Deferred();
			var script = $document.createElement('script');
			script.src = src;
			script.onload = function (e) {
				deferred.resolve(e);
			};
			script.onerror = function (e) {
				deferred.reject(e);
			};
			$document.body.appendChild(script);
			loaded[src] = deferred;

			return deferred.promise();
		};

				// Dynamically loads the given
		var loadCSS = function (href) {
			if(loaded[href]) return loaded[href].promise();

			var deferred = $.Deferred();
			var style = $document.createElement('link');
			style.rel = 'stylesheet';
			style.type = 'text/css';
			style.href = href;
			style.onload = function (e) {
				deferred.resolve(e);
			};
			style.onerror = function (e) {
				deferred.reject(e);
			};
			$document.head.appendChild(style);
			loaded[href] = deferred;

			return deferred.promise();
		}

})(jQuery, document, uiLoad);

+function ($) {

  $(function(){

      // nav
      $(document).on('click', '[ui-nav] a', function (e) {
        var $this = $(e.target), $active;
        $this.is('a') || ($this = $this.closest('a'));
        
        $active = $this.parent().siblings( ".active" );
        $active && $active.toggleClass('active').find('> ul:visible').slideUp(200);
        
        ($this.parent().hasClass('active') && $this.next().slideUp(200)) || $this.next().slideDown(200);
        $this.parent().toggleClass('active');
        
        $this.next().is('ul') && e.preventDefault();
      });

  });
}(jQuery);

+function ($) {

  $(function(){

      $(document).on('click', '[ui-toggle]', function (e) {
      	e.preventDefault();
        var $this = $(e.target);
        $this.attr('ui-toggle') || ($this = $this.closest('[ui-toggle]'));
        var $target = $($this.attr('target')) || $this;
        $target.toggleClass($this.attr('ui-toggle'));
      });

  });
}(jQuery);