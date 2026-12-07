{{-- Skeleton for the 3D stage hero — same grid as product-gallery-buy-box.blade.php so nothing jumps when it swaps in. --}}
<section class="p3d p3d--skeleton" data-tone="light">
    <div class="p3d__inner">
        <aside class="p3d__rail">
            <div class="p3d__rail-list no-scrollbar">
                @foreach(range(1, 4) as $i)
                    <div class="p3d__rail-item">
                        <span class="p3d__rail-img skel"></span>
                        <span class="skel" style="width:70%;height:10px;border-radius:4px"></span>
                    </div>
                @endforeach
            </div>
        </aside>

        <div class="p3d__head">
            <div class="skel" style="width:90px;height:10px;border-radius:4px;margin-bottom:10px"></div>
            <div class="skel" style="width:70%;height:34px;border-radius:6px"></div>
        </div>

        <div class="p3d__stagewrap">
            <div class="p3d__stage">
                <div class="p3d__scene"><div class="p3d__card"><div class="p3d__float skel" style="border-radius:22px"></div></div></div>
            </div>
        </div>

        <div class="p3d__info">
            <div>
                <div class="skel" style="width:80px;height:12px;border-radius:4px;margin-bottom:12px"></div>
                <div style="display:flex;gap:10px">
                    @foreach(range(1, 4) as $i)
                        <div class="skel" style="width:40px;height:40px;border-radius:999px"></div>
                    @endforeach
                </div>
            </div>
            <div class="skel" style="width:100%;height:56px;border-radius:6px"></div>
            <div class="skel" style="width:120px;height:20px;border-radius:4px"></div>
            <div class="p3d__actions">
                <div class="skel" style="height:48px;border-radius:999px"></div>
                <div class="skel" style="height:48px;border-radius:999px"></div>
            </div>
        </div>
    </div>
</section>
