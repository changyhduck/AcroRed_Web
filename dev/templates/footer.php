  <footer class="site-footer">
    <div>
      <div>
        <?php if ($english): ?>
        <p><?= $page === 'index.html' ? '11F-3, No. 99, Sec. 1, Nankan Rd., Luzhu Dist., Taoyuan City, Taiwan' : 'AcroRed Technologies, Inc. · Taoyuan, Taiwan' ?></p>
        <?php else: ?>
        <p>公司地址：桃園市蘆竹區南崁路一段99號11樓之3</p>
        <?php endif; ?>
        <p class="footer-phones">
          <span><?= $english ? 'Phone: ' : '公司電話：' ?><a href="tel:+88633527678"><?= $english ? '+886 3 352 7678' : '886-3-3527678' ?></a></span>
          <span><?= $english ? 'Service hotline: ' : '服務專線：' ?><a href="tel:+88633526659">886-3-3526659</a></span>
        </p>
      </div>
      <p>&copy; 2007-2027 <?= $english ? 'AcroRed Technologies, Inc. All rights reserved.' : '瑞紅科技 | 版權所有' ?></p>
    </div>
  </footer>
