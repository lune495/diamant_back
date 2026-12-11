<?php

namespace App\GraphQL\Query;

use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Query;
use Rebing\GraphQL\Support\Facades\GraphQL;
use App\Models\TypePaiement;
class TypePaiementQuery extends Query
{
    protected $attributes = [
        'name' => 'type_paiements'
    ];

    public function type(): Type
    {
        return Type::listOf(GraphQL::type('TypePaiement'));
    }

    public function args(): array
    {
        return
        [
            'id'                  => ['type' => Type::int()],
            'designation'         => ['type' => Type::string()],
        ];
    }

    public function resolve($root, $args)
    {
        $query = TypePaiement::query();
        // dd($query->get());
        if (isset($args['id']))
        {
            $query = $query->where('id', $args['id']);
        }
        $query->orderBy('id', 'desc');
        $query = $query->get();
        return $query->map(function (TypePaiement $item)
        {
            return
            [
                'id'                      => $item->id,
                'designation'             => $item->designation
            ];
        });
    }
}
