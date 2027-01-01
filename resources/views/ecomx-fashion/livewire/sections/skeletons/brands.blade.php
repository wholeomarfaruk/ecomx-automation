<div>
    <section class="container section" aria-label="Brands loading">
        <div class="skel skel--text" style="width:220px;height:22px;margin-bottom:20px"></div>
        <div class="brand-grid">
            @foreach(range(1, 6) as $skeletonIndex)
                <div class="skel brand-tile"></div>
            @endforeach
        </div>
    </section>
</div>
