// Only same-origin modules explicitly listed in the deployed registry can add actions.
const actionArea = document.createElement('div');
actionArea.id = 'adak-plugin-actions';
actionArea.setAttribute('dir', 'rtl');
document.body.append(actionArea);

function addAction(title, callback) {
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = title;
  button.className = 'adak-plugin-action';
  button.addEventListener('click', callback);
  actionArea.append(button);
}

fetch('/plugins/index.json', { cache: 'no-cache' }).then(response => response.json()).then(async registry => {
  for (const plugin of registry.plugins ?? []) {
    if (!plugin.enabled || !/^\/[a-z0-9/_-]+\.js$/.test(plugin.module) || !plugin.module.startsWith('/plugins/')) continue;
    try { (await import(plugin.module)).activate({ addAction }); } catch (error) { console.warn('Adak plugin unavailable:', plugin.id, error); }
  }
}).catch(() => {});
