<?php
declare(strict_types=1);
function render_service_grid(array $result, string $keyword, string $category, string $status): void {
    $hues     = [172, 210, 24, 330, 262, 45];
    $services = $result['items'];

    if (empty($services)) {
        ?>
        <div class="card empty">
          <span aria-hidden="true">🔍</span>
          <?php if ($keyword !== ''): ?>
            No services match “<?= e($keyword) ?>”. Try another keyword or filter.
          <?php else: ?>
            No services match your selected filters.
          <?php endif; ?>
        </div>
        <?php
        return;
    }
    ?>
    <div class="grid">
      <?php foreach ($services as $service): ?>
        <?php
        $hue         = $hues[((int)$service['id'] - 1) % count($hues)];
        $initial     = strtoupper(mb_substr($service['helper_name'], 0, 1));
        $reviewCount = (int)$service['review_count'];
        $avgRating   = (float)$service['avg_rating'];
        $isVerified  = !empty($service['helper_verified']) || !empty($service['certification_path']);
        ?>
        <article class="card svc">
          <div class="row">
            <div class="av" style="background:hsl(<?= $hue ?>, 55%, 38%)" aria-hidden="true"><?= e($initial) ?></div>
            <div class="svc-meta">
              <div class="row between">
                <h3 class="svc-title">
                  <a href="service_detail.php?id=<?= (int)$service['id'] ?>"><?= e($service['title']) ?></a>
                </h3>
                <span class="rating-pill" title="Average rating">
                  <?php if ($reviewCount > 0): ?>
                    <span class="star" aria-hidden="true">★</span> <?= number_format($avgRating, 1) ?> <span class="muted">(<?= $reviewCount ?>)</span>
                  <?php else: ?>
                    <span class="muted">New</span>
                  <?php endif; ?>
                </span>
              </div>
              <div class="row wrapf svc-sub">
                <span class="muted sm"><?= e($service['helper_name']) ?></span>
                <?php if ($isVerified): ?>
                  <span class="verified-chip" title="Verified helper">✓ Verified</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <p class="muted svc-desc"><?= e($service['description']) ?></p>

          <div class="svc-foot">
            <div class="row between">
              <span class="price">৳<?= number_format((float)$service['price'], 0) ?></span>
              <span class="badge b-<?= e($service['status']) ?>"><?= e($service['status']) ?></span>
            </div>
            <?php if ($service['status'] === 'busy'): ?>
              <button class="btn block" type="button" disabled>Currently busy</button>
            <?php else: ?>
              <a class="btn block" href="service_detail.php?id=<?= (int)$service['id'] ?>">Book now</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($result['pages'] > 1): ?>
      <nav class="pagination" aria-label="Services pagination">
        <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
          <?php
          $query = [];
          if ($keyword !== '') $query['q'] = $keyword;
          if ($category !== '') $query['category'] = $category;
          if ($status !== '') $query['status'] = $status;
          $query['page'] = $p;
          $isCurrent = ($p === $result['page']);
          ?>
          <a class="btn tiny <?php echo $isCurrent ? '' : 'ghost'; ?>"
             data-page="<?= $p ?>"
             href="index.php?<?= e(http_build_query($query)) ?>"
             <?php if ($isCurrent) echo 'aria-current="page"'; ?>><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
    <?php
}
