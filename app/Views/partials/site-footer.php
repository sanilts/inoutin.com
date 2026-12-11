<footer class="site-foot">
  <div class="wrap">
    <p>Destination data from <a href="https://www.wikidata.org/" rel="noopener">Wikidata</a> (CC0). Travel guide extracts from <a href="https://en.wikivoyage.org/" rel="noopener">Wikivoyage</a> and <a href="https://en.wikipedia.org/" rel="noopener">Wikipedia</a> (CC BY-SA 4.0). Photos from <a href="https://commons.wikimedia.org/" rel="noopener">Wikimedia Commons</a>, credited on each page.</p>
    <p><a href="/privacy">Privacy notice</a> · <a href="/terms">Terms of use</a> · <a href="/review-guidelines">How reviews work</a><?php if ((string) \App\Services\Settings::get('tp_mode', 'off') === 'consent' && (int) \App\Services\Settings::get('tp_project_id', '') > 0): ?> · <a href="/privacy#cookies" onclick="return window.inoutinCookieSettings ? window.inoutinCookieSettings() : true">Cookie settings</a><?php endif; ?></p>
    <p>&copy; <?= date('Y') ?> inoutin.com</p>
  </div>
</footer>
