<?php
namespace App\GraphQL\Type;

use App\Models\Notification;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Type as GraphQLType;

class NotificationType extends GraphQLType
{
    protected $attributes = [
        'name'          => 'Notification',
        'description'   => ''
    ];

    public function fields(): array
    {
       return
            [ 
                'id'                      => ['type' => Type::id(), 'description' => ''],
                'dossier'                 => ['type' => GraphQL::type('Dossier')],
                'dossier_id'              => ['type' => Type::int()],
                'rdv'                     => ['type' => Type::string()],
                'lu'                      => ['type' => Type::boolean()],
            ];
    }

    // You can also resolve a field by declaring a method in the class
    // with the following format resolve[FIELD_NAME]Field()
    // protected function resolveNom_CompletField($root, array $args)
    // {
    //     return strtolower($root->nom_complet);
    // }
}