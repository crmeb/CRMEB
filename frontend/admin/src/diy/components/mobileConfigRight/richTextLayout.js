import { Boot, DomEditor } from '@wangeditor/editor';
import { h } from 'snabbdom';

const type = 'diy-layout';
const containers = 'div, section, article, header, footer, main, aside, figure, figcaption';
const nativeStyles = {
  p: ['text-align', 'line-height', 'text-indent'],
  span: ['color', 'background-color', 'font-size', 'font-family'],
};

// 只标记默认解析器会打平的容器和自定义样式，常规段落、字号、颜色等仍交给原工具栏处理。
function markLayout(html) {
  if (!html.includes('<')) return html;
  const template = document.createElement('template');
  template.innerHTML = html;
  for (const el of template.content.querySelectorAll(`${containers}, p, span`)) {
    if (el.hasAttribute('data-w-e-type')) continue;
    const supported = nativeStyles[el.localName];
    if (supported && !el.className && Array.from(el.style).every((key) => supported.includes(key))) continue;
    el.setAttribute('data-w-e-type', type);
  }
  return template.innerHTML.trim();
}

function parseElemHtml(el, children) {
  const attrs = {};
  if (el.hasAttribute('style')) attrs.style = el.getAttribute('style');
  if (el.className) attrs.class = el.className;
  return { type, tag: el.localName, attrs, children };
}

function elemToHtml(node, childrenHtml) {
  const el = document.createElement(node.tag);
  for (const [key, value] of Object.entries(node.attrs)) el.setAttribute(key, value);
  // 用浏览器转义属性，子节点已经由编辑器序列化，无需逐层重新解析。
  const end = `</${node.tag}>`;
  return el.outerHTML.slice(0, -end.length) + childrenHtml + end;
}

function enableLayout(editor) {
  const { isInline, setHtml, getHtml } = editor;
  editor.isInline = (node) => (node.type === type ? node.tag === 'span' : isInline(node));

  // v5 卸载时只移除监听，快速切换组件还需取消已排队的选区回调。
  const { onDOMSelectionChange } = DomEditor.getTextarea(editor);
  editor.once('destroyed', () => onDOMSelectionChange?.cancel?.());

  let source;
  let initial;
  editor.setHtml = (html = '') => {
    setHtml(markLayout(html));
    source = html;
    initial = getHtml();
  };
  // 初始化、聚焦和移动光标都会触发 onChange，正文未变时保留原始源码。
  editor.getHtml = () => {
    const current = getHtml();
    return current === initial ? source : current;
  };
}

Boot.registerModule({
  editorPlugin(editor) {
    // 模块注册是全局的，只在装修富文本挂载完成、首次回填之前启用。
    if (editor.getConfig().onCreated) {
      editor.once('created', () => {
        if (editor.getEditableContainer().closest('[data-diy-rich-text]')) enableLayout(editor);
      });
    }
    return editor;
  },
  parseElemsHtml: [{ selector: `:is(${containers}, p, span)[data-w-e-type="${type}"]`, parseElemHtml }],
  renderElems: [{ type, renderElem: (node, children) => h(node.tag, { attrs: node.attrs }, children) }],
  elemsToHtml: [{ type, elemToHtml }],
});
