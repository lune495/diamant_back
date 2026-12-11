<?php
namespace App\GraphQL\Type;

// use App\Models\Depense;
use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Rebing\GraphQL\Support\Type as GraphQLType;
use Carbon\Carbon;
class ClotureCaisseType extends GraphQLType
{
    protected $attributes = [
        'name'          => 'ClotureCaisse',
        'description'   => ''
    ];

    public function fields(): array
    {
       return
            [
                'id'                        => ['type' => Type::id(), 'description' => ''],
                'date_fermeture'            => ['type' => Type::string()],
                'date_ouverture'            => ['type' => Type::string()],
                'montant_total'             => ['type' => Type::int()],
                'user_id'                   => ['type' => Type::int()],
                'user'                      => ['type' => GraphQL::type('User')],
                'date_fermeture_fr'         => ['type' => Type::string()],
            ];
    }

    // You can also resolve a field by declaring a method in the class
    // with the following format resolve[FIELD_NAME]Field()
    // protected function resolveEmailField($root, array $args)
    // {
    //     return strtolower($root->email);
    // }

    protected function resolveDateOuvertureField($root, $args)
    {
        if (!isset($root['date_fermeture'])) {
            return Carbon::parse($root['date_fermeture'])->subDay();
        }

        $dateFermeture = $root['date_fermeture'];

        // Récupérer l'enregistrement avec la date de fermeture précédant celle actuelle
        $previousCloture = \DB::table('cloture_caisses') // Remplacez par votre table
            ->where('date_fermeture', '<', $dateFermeture)
            ->orderBy('date_fermeture', 'desc') // Trier par ordre décroissant pour obtenir la dernière
            ->first();

        // Si aucun enregistrement trouvé, retourner null
        if (!$previousCloture) {
            return "2024-10-23 12:36:57";
        }

        // Retourner la date de fermeture formatée comme date d'ouverture
        return $previousCloture->date_fermeture;
    }

    protected function resolveCreatedAtField($root, $args)
    {
        if (!isset($root['created_at']))
        {
            $created_at = $root->created_at;
        }
        else
        {
            $created_at = $root['created_at'];
        }
        return Carbon::parse($created_at)->format('d/m/Y H:i:s');
    }
    protected function resolveDateFermetureFrField($root, $args)
    {
        if (!isset($root['date_fermeture_fr'])) {
            $date_fermeture_fr = $root['date_fermeture'];
        } else {
            $date_fermeture_fr = $root['date_fermeture_fr'];
        }
    
        return Carbon::parse($date_fermeture_fr)->format('d/m/Y H:i:s');
    }
}