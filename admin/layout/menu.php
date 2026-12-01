<?php
// Daftar menu sidebar. Dipakai oleh header.php untuk sidebar desktop dan mobile.
foreach ($menu as $item):
    $active = menu_active($item, $currentPage);
    $class = $active ? 'bg-white/15 text-white' : 'text-white/70 hover:text-white hover:bg-white/10';
    if (!empty($item['highlight'])) {
        $class .= ' border border-primary-300';
    }
?>
    <?php if (!empty($item['children'])): ?>
        <div class="space-y-1">
            <button type="button" onclick="this.nextElementSibling.classList.toggle('hidden')" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg <?= $class ?> transition text-sm font-medium">
                <?= menu_icon($icons, $item['icon']) ?>
                <span class="flex-1 text-left"><?= esc($item['label']) ?></span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div class="<?= $active ? '' : 'hidden' ?> space-y-0.5">
                <?php foreach ($item['children'] as $child): ?>
                    <a href="<?= $child['url'] ?>" class="block pl-12 pr-3 py-2 text-sm rounded-lg <?= menu_active($child, $currentPage) ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' ?>"><?= esc($child['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <a href="<?= $item['url'] ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg <?= $class ?> transition text-sm font-medium">
            <?= menu_icon($icons, $item['icon']) ?>
            <span><?= esc($item['label']) ?></span>
        </a>
    <?php endif; ?>
<?php endforeach; ?>
