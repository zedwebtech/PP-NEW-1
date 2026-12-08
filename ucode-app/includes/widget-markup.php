<?php
// Shared chat widget markup, used by the same-origin include and the cross-domain embed.
// Company name is injected client-side from #uc-chat[data-company] (works for embed too).
function uc_widget_markup(string $prompt, string $bubble = ''): string
{
    $bub = '';
    if ($bubble !== '') {
        $b = htmlspecialchars($bubble, ENT_QUOTES, 'UTF-8');
        $bub = '<div id="uc-bubble" class="uc-bubble-prompt" data-testid="chat-bubble-prompt">'
            . '<button type="button" id="uc-bubble-close" class="uc-bubble-close" aria-label="Dismiss" data-testid="chat-bubble-close">&times;</button>'
            . '<span>' . $b . '</span></div>';
    }

    $spark = '<svg class="uc-spark" viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M12 2l1.6 4.9L18.5 8l-4.9 1.6L12 14.5 10.4 9.6 5.5 8l4.9-1.1L12 2zm6.5 9l.9 2.7 2.6.9-2.6.9-.9 2.6-.9-2.6-2.6-.9 2.6-.9.9-2.7z"/></svg>';

    return $bub . <<<HTML
  <button type="button" id="uc-launcher" class="uc-launcher" data-testid="chat-launcher">
    {$spark}
    <span class="uc-launcher-title"><span class="uc-company"></span> Assistant</span>
    <svg class="uc-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><polyline points="18 15 12 9 6 15"/></svg>
  </button>

  <div id="uc-panel" class="uc-panel" role="dialog" aria-label="Assistant" data-testid="chat-panel">
    <div class="uc-head">
      <button type="button" id="uc-expand" class="uc-headbtn" aria-label="Expand" title="Expand" data-testid="chat-expand">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
      </button>
      <div class="uc-head-title"><span class="uc-company"></span> Assistant {$spark}</div>
      <button type="button" id="uc-close" class="uc-headbtn" aria-label="Minimize" title="Minimize" data-testid="chat-close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><polyline points="6 9 12 15 18 9"/></svg>
      </button>
    </div>

    <div class="uc-body" id="uc-body" data-testid="chat-body"></div>

    <form class="uc-form" id="uc-form" data-testid="chat-lead-form">
      <input type="text"  id="uc-name"  placeholder="Your name" data-testid="chat-name" required>
      <input type="email" id="uc-email" placeholder="Email address" data-testid="chat-email" required>
      <input type="tel"   id="uc-phone" placeholder="Phone number" data-testid="chat-phone" required>
      <textarea id="uc-issue" class="uc-textarea" rows="3" placeholder="Explain the issue you are facing" data-testid="chat-issue" required></textarea>
      <div class="uc-form-err" id="uc-form-err"></div>
      <button type="submit" class="uc-send-btn" data-testid="chat-start">Send</button>
    </form>

    <form class="uc-composer" id="uc-composer" style="display:none;" data-testid="chat-composer">
      <button type="button" id="uc-composer-close" class="uc-composer-close" aria-label="Close chat" title="Close chat" data-testid="chat-composer-close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><polyline points="6 9 12 15 18 9"/></svg>
      </button>
      <button type="button" id="uc-menu-btn" class="uc-menu-btn" aria-label="Menu" data-testid="chat-menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div id="uc-menu" class="uc-menu" style="display:none;" data-testid="chat-menu-pop">
        <button type="button" id="uc-menu-connect" data-testid="chat-menu-connect">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="17" height="17"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M12 7v6M9 10l3 3 3-3"/></svg>
          <span>Connect to Server</span>
        </button>
        <button type="button" id="uc-menu-startover" data-testid="chat-menu-startover">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="17" height="17"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
          <span>Start over</span>
        </button>
      </div>
      <input type="text" id="uc-input" placeholder="Type a message…" data-testid="chat-input" autocomplete="off">
      <button type="submit" class="uc-icon-btn" aria-label="Send" data-testid="chat-send">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      </button>
    </form>
  </div>
HTML;
}
