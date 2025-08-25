# Guide de Contribution

Merci de votre intérêt pour contribuer au Bundle Orange Money ! Ce guide vous aidera à comprendre comment participer au développement.

## Comment Contribuer

### Signaler des Bugs

1. Vérifiez d'abord que le bug n'a pas déjà été signalé dans les [Issues](https://github.com/mrrootc/orange-money-bundle/issues)
2. Créez une nouvelle issue avec :
   - Une description claire du problème
   - Les étapes pour reproduire le bug
   - Votre environnement (PHP, Symfony, OS)
   - Les logs d'erreur si disponibles

### Proposer des Améliorations

1. Ouvrez une issue pour discuter de votre idée
2. Attendez les retours avant de commencer le développement
3. Suivez les standards de codage du projet

### Soumettre du Code

#### Prérequis

- PHP 8.1 ou supérieur
- Composer
- Git

#### Processus

1. **Fork** le repository
2. **Clone** votre fork :
   ```bash
   git clone https://github.com/mrrootc/orange-money-bundle.git
   cd orange-money-bundle
   ```

3. **Installez** les dépendances :
   ```bash
   composer install
   ```

4. **Créez** une branche pour votre feature :
   ```bash
   git checkout -b feature/ma-nouvelle-fonctionnalite
   ```

5. **Développez** votre fonctionnalité
6. **Testez** votre code :
   ```bash
   php vendor/bin/phpunit
   php test_orange_money.php
   ```

7. **Committez** vos changements :
   ```bash
   git add .
   git commit -m "feat: description de la fonctionnalité"
   ```

8. **Poussez** vers votre fork :
   ```bash
   git push origin feature/ma-nouvelle-fonctionnalite
   ```

9. **Créez** une Pull Request

## Standards de Codage

### PHP

- Suivez les standards PSR-12
- Utilisez des noms de variables et fonctions explicites
- Commentez le code complexe
- Respectez la structure existante du projet

### Commits

Utilisez le format [Conventional Commits](https://www.conventionalcommits.org/) :

- `feat:` pour une nouvelle fonctionnalité
- `fix:` pour une correction de bug
- `docs:` pour la documentation
- `test:` pour les tests
- `refactor:` pour le refactoring
- `style:` pour le formatage

### Tests

- Ajoutez des tests pour toute nouvelle fonctionnalité
- Assurez-vous que tous les tests passent
- Maintenez une couverture de code élevée

## Structure du Projet

```
orange-money-bundle/
├── src/OrangeMoneyBundle/          # Code source du bundle
│   ├── Controller/                 # Contrôleurs
│   ├── Service/                    # Services métier
│   ├── Model/                      # Modèles de données
│   └── DependencyInjection/       # Configuration DI
├── templates/                      # Templates Twig
├── tests/                          # Tests PHPUnit
├── docs/                           # Documentation
└── config/                         # Configuration
```

## Processus de Review

1. Toutes les Pull Requests doivent être reviewées
2. Les tests doivent passer
3. Le code doit respecter les standards
4. La documentation doit être mise à jour si nécessaire

## Questions ?

N'hésitez pas à :
- Ouvrir une issue pour poser des questions
- Consulter la documentation existante
- Contacter les mainteneurs

## Code de Conduite

Ce projet adhère au [Contributor Covenant](https://www.contributor-covenant.org/). En participant, vous vous engagez à respecter ce code.

## Licence

En contribuant, vous acceptez que vos contributions soient sous licence MIT.