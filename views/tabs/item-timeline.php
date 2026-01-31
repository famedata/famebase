<?php
/**
 * modules/famebase/views/tabs/item-timeline.php
 * Merged Temporal Layer: Factual Statements + AI Contextual Milestones (Fixed)
 */

$timelineEvents = [];

// 1. Process Factual Dates from $propertiesList (Standard Knowledge Graph Data)
if (!empty($propertiesList)) {
    foreach ($propertiesList as $pid => $prop) {
        foreach ($prop['values'] as $val) {
            $date = $val['value_date'] ?? null;
            if ($date && $date !== '0000-00-00') {
                $timelineEvents[] = [
                    'date'      => $date,
                    'type'      => 'fact',
                    'label'     => $prop['name'],
                    'content'   => renderStatementValue($val),
                    'timestamp' => strtotime($date)
                ];
            }
        }
    }
}

// 2. Process Contextual Milestones (Wrapped in Try-Catch to prevent crash)
try {
    // Check if table exists before querying
    $checkTable = $pdo->query("SHOW TABLES LIKE 'context_statements'");
    if ($checkTable->rowCount() > 0) {
        $stmtCtx = $pdo->prepare("
            SELECT cs.*, ct.type_key 
            FROM context_statements cs
            JOIN context_types ct ON cs.context_type_id = ct.type_id
            WHERE cs.item_id = ? 
            AND cs.status = 'published' 
            AND cs.valid_from IS NOT NULL
        ");
        $stmtCtx->execute([$item['item_id']]);

        foreach ($stmtCtx->fetchAll(PDO::FETCH_ASSOC) as $ctx) {
            $timelineEvents[] = [
                'date'      => $ctx['valid_from'],
                'type'      => 'context',
                'label'     => str_replace('_', ' ', $ctx['type_key']),
                'content'   => $ctx['statement'],
                'intensity' => (float)$ctx['intensity'],
                'timestamp' => strtotime($ctx['valid_from'])
            ];
        }
    }
} catch (PDOException $e) {
    // Silently fail if table is missing, log the error for admin
    error_log("Timeline Warning: context_statements table missing.");
}

// 3. Chronological Sort (Newest First)
if (!empty($timelineEvents)) {
    usort($timelineEvents, function($a, $b) {
        return $b['timestamp'] <=> $a['timestamp'];
    });
}
?>

<div class="relative max-w-5xl mx-auto px-4 py-10">
    <div class="absolute left-10 md:left-1/2 h-full w-px bg-gradient-to-b from-blue-500 via-slate-200 to-transparent -translate-x-1/2 z-0"></div>

    <div class="space-y-20 relative z-10">
        <?php foreach ($timelineEvents as $index => $event): 
            $isLeft = $index % 2 === 0;
            $isFact = $event['type'] === 'fact';
        ?>
            <div class="relative flex flex-col md:flex-row items-center justify-between group">
                
                <div class="absolute left-10 md:left-1/2 -translate-x-1/2 -top-8 z-30">
                    <span class="px-4 py-1 rounded-full bg-white border border-slate-100 text-[10px] font-black text-slate-500 shadow-sm uppercase tracking-tighter">
                        <?= date('M Y', $event['timestamp']) ?>
                    </span>
                </div>

                <div class="w-full md:w-[42%] <?= $isLeft ? 'order-2 md:order-1' : 'hidden md:block opacity-0 order-2' ?>">
                    <?php if($isLeft): ?>
                        <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm group-hover:shadow-xl transition-all duration-500 hover:-translate-y-1">
                            <span class="inline-block px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest <?= $isFact ? 'bg-blue-50 text-blue-600' : 'bg-purple-50 text-purple-600' ?> mb-4">
                                <?= htmlspecialchars($event['label']) ?>
                            </span>
                            <p class="text-base font-bold text-slate-800 leading-snug"><?= $event['content'] ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="w-12 h-12 rounded-2xl border-4 border-white shadow-lg flex items-center justify-center z-20 order-1 md:order-2 my-8 md:my-0 transition-transform group-hover:scale-110 <?= $isFact ? 'bg-blue-600' : 'bg-purple-600' ?>">
                    <i class="fas <?= $isFact ? 'fa-calendar-check' : 'fa-brain' ?> text-white text-xs"></i>
                </div>

                <div class="w-full md:w-[42%] <?= !$isLeft ? 'order-3' : 'hidden md:block opacity-0 order-3' ?>">
                    <?php if(!$isLeft): ?>
                        <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm group-hover:shadow-xl transition-all duration-500 hover:-translate-y-1">
                            <span class="inline-block px-3 py-1 rounded-full text-[8px] font-black uppercase tracking-widest <?= $isFact ? 'bg-blue-50 text-blue-600' : 'bg-purple-50 text-purple-600' ?> mb-4">
                                <?= htmlspecialchars($event['label']) ?>
                            </span>
                            <p class="text-base font-bold text-slate-800 leading-snug"><?= $event['content'] ?></p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($timelineEvents)): ?>
        <div class="py-32 text-center bg-slate-50 border-2 border-dashed border-slate-200 rounded-[4rem]">
            <i class="fas fa-hourglass-start text-slate-200 text-6xl mb-6"></i>
            <h4 class="text-slate-400 font-black uppercase tracking-widest text-sm">Temporal Void</h4>
            <p class="text-slate-400 text-xs mt-2">No dated markers exist for this node.</p>
        </div>
    <?php endif; ?>
</div>