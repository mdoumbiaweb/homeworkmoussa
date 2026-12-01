<?php
namespace App\Form;
use App\Entity\Article;
use App\Entity\Categorie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;
class ArticleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'constraints' => [new NotBlank(), new Length(max: 255)],
            ])
            ->add('datePublication', DateType::class, [
                'label' => 'Date de publication',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new NotBlank()],
            ])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Categorie::class,
                'choice_label' => 'titre',
                'placeholder' => 'Choisir une catégorie',
                'constraints' => [new NotBlank()],
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix',
                'input' => 'string',
                'constraints' => [
                    new NotBlank(),
                    new Range(min: 0, max: 99999999.99),
                ],
            ])
            ->add('resume', TextareaType::class, [
                'label' => 'Résumé',
                'constraints' => [new NotBlank()],
            ])
            ->add('image', TextType::class, [
                'label' => 'Image : nom ou description',
                'constraints' => [new NotBlank(), new Length(max: 255)],
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Commentaire',
                'constraints' => [new NotBlank()],
            ]);
    }
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Article::class,
        ]);
    }
}
