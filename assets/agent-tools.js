(() => {
  const context = document.modelContext || navigator.modelContext;
  if (!context?.registerTool) return;
  let controller;
  async function register() {
    controller?.abort();
    controller = new AbortController();
    const signal = controller.signal;
    const response = await fetch('/public-content/tools.json', {signal, credentials:'omit'});
    if (!response.ok) throw new Error('ARI public tools unavailable');
    const tools = await response.json();
    await Promise.all(tools.map(tool => context.registerTool({
      name:tool.name, description:tool.description, inputSchema:tool.inputSchema,
      annotations:{readOnlyHint:true,consequentialHint:false,untrustedContentHint:true},
      execute:async (input = {}, options = {}) => {
        const result = await fetch('/mcp', {
          method:'POST', credentials:'omit', signal:options.signal,
          headers:{'Content-Type':'application/json','Accept':'application/json, text/event-stream','MCP-Protocol-Version':'2025-11-25'},
          body:JSON.stringify({jsonrpc:'2.0',id:crypto.randomUUID(),method:'tools/call',params:{name:tool.name,arguments:input}})
        });
        const data = await result.json();
        if (!result.ok || data.error || data.result?.isError) throw new Error(data.error?.message || 'ARI public tool failed');
        return data.result.content.map(item => item.text || '').join('\n');
      }
    }, {signal})));
  }
  const start = () => {
    const ready = register().catch(error => {if(error.name !== 'AbortError') console.warn('ARI public agent tools:',error.message);});
    context.waitForToolsUntil?.(ready);
  };
  start();
  window.addEventListener('pagehide',()=>controller?.abort());
  window.addEventListener('pageshow',event=>{if(event.persisted)start();});
})();
