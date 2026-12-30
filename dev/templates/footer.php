  <footer class="site-footer">
    <div>
      <?php if ($english && $page === 'index.html'): ?>
      <div>
        <p>11F-3, No. 99, Sec. 1, Nankan Rd., Luzhu Dist., Taoyuan City, Taiwan</p>
        <p>Phone <a href="tel:+88633527678">+886 3 352 7678</a></p>
      </div>
      <?php elseif ($english): ?>
      <p>AcroRed Technologies, Inc.</p>
      <p>Taoyuan, Taiwan · <a href="tel:+88633527678">+886 3 352 7678</a></p>
      <?php else: ?>
      <div><p>公司地址：桃園市蘆竹區南崁路一段99號11樓之3</p><p>公司電話：886-3-3527678</p></div>
      <?php endif; ?>
      <p>&copy; 2007-2027 <?= $english ? 'AcroRed Technologies, Inc. All rights reserved.' : '瑞紅科技 | 版權所有' ?></p>
    </div>
  </footer>
