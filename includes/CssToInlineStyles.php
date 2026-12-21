<?php
namespace Pelago;

// CssToInlineStyles 单文件版（无
class CssToInlineStyles
{
        // 将 HTML 和 CSS 合并，生成带行内样式的
    public function convert($html, $css = '')
    {
        // 确保 HTML 有基本结构
        if (stripos($html, '<html') === false && stripos($html, '<body') === false) {
            $html = '<html><body>' . $html . '</body></html>';
        }

        $document = $this->createDomDocumentFromHtml($html);
        $xpath = new \DOMXPath($document);

        // 解析 CSS
        $rules = $this->parseCss($css);

        // 按 specificity 排序（低 specificity 先应用，高 specificity 后应用覆盖）
        usort($rules, function ($a, $b) {
            return $this->compareSpecificity($a['specificity'], $b['specificity']);
        });

        // 应用规则
        foreach ($rules as $rule) {
            $elements = @$xpath->query($this->cssSelectorToXpath($rule['selector']));
            if ($elements === false) continue;
            foreach ($elements as $element) {
                if (!($element instanceof \DOMElement)) continue;
                $this->appendStyle($element, $rule['properties']);
            }
        }

        return $this->getHtmlFromDomDocument($document);
    }

        // 解析 CSS 文本为规则数组
    private function parseCss($css)
    {
        $rules = [];
        // 移除注释
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);

        // 匹配选择器 + 规则块
        if (preg_match_all('/([^{]+)\{([^}]*)\}/', $css, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $selectors = explode(',', $match[1]);
                $properties = trim($match[2]);
                if (empty($properties)) continue;
                foreach ($selectors as $selector) {
                    $selector = trim($selector);
                    if (empty($selector)) continue;
                    $rules[] = [
                        'selector' => $selector,
                        'properties' => $properties,
                        'specificity' => $this->calculateSpecificity($selector),
                    ];
                }
            }
        }
        return $rules;
    }

        // 计算 CSS 选择器 specificity (a,b,c)
    // a = ID 数量, b = 类/属性/伪类 数量, c = 标签/伪元素 数量
    private function calculateSpecificity($selector)
    {
        $a = substr_count($selector, '#');
        $b = preg_match_all('/(\.[a-zA-Z0-9_-]+|\[[^\]]+\]|:(?!:)[a-zA-Z-]+)/', $selector, $_);
        $c = preg_match_all('/(^|\s|\+>|~)[a-zA-Z0-9_-]+/', $selector, $_);
        return [$a, $b, $c];
    }

        // 比较 specificity
    private function compareSpecificity($a, $b)
    {
        for ($i = 0; $i < 3; $i++) {
            if ($a[$i] != $b[$i]) {
                return $a[$i] <=> $b[$i];
            }
        }
        return 0;
    }

        // CSS 选择器转 XPath（简化版，支持常用选择器）
    private function cssSelectorToXpath($selector)
    {
        $selector = trim($selector);
        $parts = preg_split('/\s+/', $selector);
        $xpath = '//';
        $first = true;

        foreach ($parts as $part) {
            if (!$first) $xpath .= '//';
            $first = false;

            // 处理子选择器 >
            if (strpos($part, '>') === 0) {
                $part = substr($part, 1);
                $xpath = rtrim($xpath, '/') . '/';
            }

            // 提取标签名
            if (preg_match('/^([a-zA-Z0-9_-]+)/', $part, $m)) {
                $xpath .= $m[1];
                $part = substr($part, strlen($m[1]));
            } else {
                $xpath .= '*';
            }

            // 处理 ID
            if (preg_match_all('/#([a-zA-Z0-9_-]+)/', $part, $m)) {
                foreach ($m[1] as $id) {
                    $xpath .= '[@id="' . $id . '"]';
                }
            }

            // 处理 class
            if (preg_match_all('/\.([a-zA-Z0-9_-]+)/', $part, $m)) {
                foreach ($m[1] as $cls) {
                    $xpath .= '[contains(concat(" ", normalize-space(@class), " "), " ' . $cls . ' ")]';
                }
            }

            // 处理属性选择器 [attr="value"]
            if (preg_match_all('/\[([^\]]+)\]/', $part, $m)) {
                foreach ($m[1] as $attr) {
                    if (strpos($attr, '=') !== false) {
                        list($name, $val) = explode('=', $attr, 2);
                        $name = trim($name);
                        $val = trim($val, '"\'');
                        $xpath .= '[@' . $name . '="' . $val . '"]';
                    } else {
                        $xpath .= '[@' . trim($attr) . ']';
                    }
                }
            }

            // 处理伪类（简化处理）
            $part = preg_replace('/:[a-zA-Z-]+(\([^)]*\))?/', '', $part);
        }

        return $xpath;
    }

        // 将 CSS 属性追加到元素的 style 属性中
    private function appendStyle(\DOMElement $element, $properties)
    {
        $properties = trim($properties, "; \t\n\r");
        if (empty($properties)) return;

        $currentStyle = '';
        if ($element->hasAttribute('style')) {
            $currentStyle = trim($element->getAttribute('style'), "; \t\n\r");
        }

        // 解析现有属性为关联数组
        $existing = [];
        if (!empty($currentStyle)) {
            foreach (explode(';', $currentStyle) as $prop) {
                $prop = trim($prop);
                if (empty($prop)) continue;
                if (($pos = strpos($prop, ':')) !== false) {
                    $key = trim(substr($prop, 0, $pos));
                    $existing[strtolower($key)] = $prop;
                }
            }
        }

        // 解析新属性，覆盖旧属性（相同 key）
        foreach (explode(';', $properties) as $prop) {
            $prop = trim($prop);
            if (empty($prop)) continue;
            if (($pos = strpos($prop, ':')) !== false) {
                $key = trim(substr($prop, 0, $pos));
                $existing[strtolower($key)] = $prop;
            }
        }

        $newStyle = implode('; ', $existing);
        $element->setAttribute('style', $newStyle);
    }

        // 从 HTML 创建 DOMDocument
    private function createDomDocumentFromHtml($html)
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $internalErrors = libxml_use_internal_errors(true);
        $document->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_use_internal_errors($internalErrors);
        return $document;
    }

        // 从 DOMDocument 获取 HTML
    private function getHtmlFromDomDocument(\DOMDocument $document)
    {
        // 获取 <html> 标签内的内容
        $html = $document->saveHTML();
        // 移除 DOCTYPE
        $html = preg_replace('/<!DOCTYPE[^>]*>/i', '', $html);
        // 移除 <html> 和 </html> 标签
        $html = preg_replace('/<html[^>]*>/i', '', $html);
        $html = preg_replace('/<\/html>/i', '', $html);
        // 移除 <head> 内容
        $html = preg_replace('/<head>.*?<\/head>/is', '', $html);
        // 移除 <body> 标签但保留内容
        $html = preg_replace('/<body[^>]*>/i', '', $html);
        $html = preg_replace('/<\/body>/i', '', $html);
        return trim($html);
    }
}
