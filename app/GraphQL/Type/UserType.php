<?php
namespace App\GraphQL\Type;

use App\Models\User;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Type as GraphQLType;

class UserType extends GraphQLType
{
    protected $attributes = [
        'name'          => 'User',
        'description'   => ''
    ];

    public function fields(): array
    {
       return
            [
                'id'                        => ['type' => Type::id(), 'description' => ''],
                'name'                      => ['type' => Type::string()],
                'email'                     => ['type' => Type::string()],
                'role_id'                   => ['type' => Type::int()],
                'actif'                     => ['type' => Type::boolean()],
                'role'                      => ['type' => GraphQL::type('Role')],
            ];
    }
}