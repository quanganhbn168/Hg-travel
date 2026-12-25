<?php

namespace Tests\Unit;

use App\Models\Destination;
use App\Models\Tour;
use App\Services\DestinationTreeService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DestinationTreeServiceTest extends TestCase
{
    #[Test]
    public function it_resolves_descendants_and_removes_selected_ancestors(): void
    {
        $root = $this->destination(1, 'chau-a', 'Châu Á', null, 'continent');
        $country = $this->destination(2, 'trung-quoc', 'Trung Quốc', 1, 'country');
        $city = $this->destination(3, 'thuong-hai', 'Thượng Hải', 2, 'city');
        $nodes = new Collection([$root, $country, $city]);
        $tree = new DestinationTreeService();

        $this->assertSame([1, 2, 3], $tree->descendantIds($root, $nodes));
        $this->assertSame([3, 2, 1], $tree->ancestorIds($city, $nodes));
        $this->assertSame([3], $tree->removeAncestorIds([1, 2, 3], $nodes));
        $this->assertSame('Châu Á / Trung Quốc / Thượng Hải', $tree->selectOptions($nodes)[2]['path']);
    }

    #[Test]
    public function it_rolls_published_tour_counts_up_the_destination_tree(): void
    {
        $root = $this->destination(1, 'chau-a', 'Châu Á', null, 'continent');
        $country = $this->destination(2, 'trung-quoc', 'Trung Quốc', 1, 'country');
        $city = $this->destination(3, 'thuong-hai', 'Thượng Hải', 2, 'city');
        $nodes = new Collection([$root, $country, $city]);
        $tour = new Tour(['name' => 'Tour Thượng Hải']);
        $tour->setRelation('destinations', new Collection([$city]));

        $counts = (new DestinationTreeService())->publishedTourCounts($nodes, new Collection([$tour]));

        $this->assertSame([1 => 1, 2 => 1, 3 => 1], $counts);
    }

    /** Lập lại bảng tra cho từng điểm từng làm mọi trang có menu chậm thêm 50-60 ms. */
    #[Test]
    public function it_indexes_a_destination_list_only_once(): void
    {
        $nodes = new class([
            $this->destination(1, 'chau-a', 'Châu Á', null, 'continent'),
            $this->destination(2, 'trung-quoc', 'Trung Quốc', 1, 'country'),
            $this->destination(3, 'thuong-hai', 'Thượng Hải', 2, 'city'),
        ]) extends Collection
        {
            public int $indexed = 0;

            public function keyBy($keyBy)
            {
                $this->indexed++;

                return parent::keyBy($keyBy);
            }

            public function groupBy($groupBy, $preserveKeys = false)
            {
                $this->indexed++;

                return parent::groupBy($groupBy, $preserveKeys);
            }
        };
        $tours = new Collection(array_map(function (int $id) use ($nodes): Tour {
            $tour = new Tour(['name' => 'Tour '.$id]);
            $tour->setRelation('destinations', new Collection([$nodes->last()]));

            return $tour;
        }, range(1, 5)));
        $tree = new DestinationTreeService();

        $counts = $tree->publishedTourCounts($nodes, $tours);
        $options = $tree->optionsWithTours($nodes, $counts);
        $tree->descendantIds(1, $nodes);
        $tree->descendantIds(2, $nodes);

        $this->assertSame([1 => 5, 2 => 5, 3 => 5], $counts);
        $this->assertCount(3, $options);
        $this->assertSame(2, $nodes->indexed);
    }

    private function destination(int $id, string $slug, string $name, ?int $parentId, string $type): Destination
    {
        $destination = new Destination([
            'slug' => $slug,
            'name' => $name,
            'parent_id' => $parentId,
            'type' => $type,
            'market' => 'international',
            'is_active' => true,
        ]);
        $destination->setAttribute('id', $id);

        return $destination;
    }
}
