<section class="container section" aria-label="Categories loading">
    <div class="skel skel--text" style="width:220px;height:22px;margin-bottom:20px"></div>
    <div class="row-scroll no-scrollbar cat-row" style="overflow:hidden">
        @foreach(range(1, 5) as $skeletonIndex)
            <div class="cat-tile">
                <span class="cat-tile__img skel"></span>
                <span class="skel" style="width:70%;height:12px;border-radius:4px"></span>
            </div>
        @endforeach
    </div>
</section>
