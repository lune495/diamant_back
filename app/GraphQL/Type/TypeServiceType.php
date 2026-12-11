<?php
namespace App\GraphQL\Type;

use App\Models\TypeService;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Type as GraphQLType;
use Carbon\Carbon;

class TypeServiceType extends GraphQLType
{
    protected $attributes = [
        'name'          => 'TypeService',
        'description'   => ''
    ];

    public function fields(): array
    {
       return
            [
                'id'                        => ['type' => Type::id(), 'description' => ''],
                'nom'                       => ['type' => Type::string()],
                'prix'                      => ['type' => Type::int()],
                'prix_service'              => ['type' => Type::int()],
                'module'                    => ['type' => GraphQL::type('Module')],
            ];
    }

    // You can also resolve a field by declaring a method in the class
    // with the following format resolve[FIELD_NAME]Field()
    // protected function resolveEmailField($root, array $args)
    // {
    //     return strtolower($root->email);
    // }
}