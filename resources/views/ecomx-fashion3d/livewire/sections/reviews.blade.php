<section class="container section" aria-label="Customer reviews">
    <x-fashion3d::section-head :kicker="$kicker" :title="$heading" :link="route('ecomx-fashion3d.reviews')" :link-label="$linkLabel" />
    <x-fashion3d::review-slider :reviews="$reviews" :show-foot="false" />
</section>
