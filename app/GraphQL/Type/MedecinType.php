<?php
namespace App\GraphQL\Type;

use App\Models\Medecin;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Type as GraphQLType;
use App\Models\{Outil};

class MedecinType extends GraphQLType
{
    protected $attributes = [
        'name'          => 'Medecin',
        'description'   => ''
    ];

    public function fields(): array
    {
       return
            [
                'id'                        => ['type' => Type::id(), 'description' => ''],
                'nom'                       => ['type' => Type::string()],
                'prenom'                    => ['type' => Type::string()],
                'module'                    => ['type' => GraphQL::type('Module')],
            ];
    }

    // You can also resolve a field by declaring a method in the class
    // with the following format resolve[FIELD_NAME]Field()
    // protected function resolveEmailField($root, array $args)
    // {
    //     return strtolower($root->email);
    // }

    // protected function resolveNomField($root, array $args)
    // {
    //     return Outil::toutEnMajuscule($root->nom);
    // }
    // protected function resolvePrenomField($root, array $args)
    // {
    //     return Outil::toutEnMajuscule($root->prenom);
    // }
}