pipeline {
    agent any

    environment {
        JAVA_HOME = 'C:\\Program Files\\Microsoft\\jdk-21.0.13.102-hotspot'
        PATH = "D:\\Tools\\apache-maven-3.10.2\\bin;D:\\Tools\\terraform;${env.PATH}"
    }

    stages {
        stage('Installation frontend') {
            steps { bat 'npm ci' }
        }

        stage('Tests Vitest') {
            steps { bat 'npm test' }
        }

        stage('Build React') {
            steps { bat 'npm run build' }
        }

        stage('Tests PHPUnit (API reference)') {
            steps {
                bat 'composer install --no-interaction'
                bat 'vendor\\bin\\phpunit'
            }
        }

        stage('Tests Auth Service (Laravel)') {
            steps {
                dir('services\\auth-service') {
                    bat 'composer install --no-interaction'
                    bat 'php -d extension=pdo_sqlite -d extension=pdo_mysql vendor\\phpunit\\phpunit\\phpunit'
                }
            }
        }

        stage('Tests Worker Service (Laravel)') {
            steps {
                dir('services\\worker-service') {
                    bat 'composer install --no-interaction'
                    bat 'php -d extension=pdo_sqlite -d extension=pdo_mysql vendor\\phpunit\\phpunit\\phpunit'
                }
            }
        }

        stage('Tests Reservation Service (Laravel)') {
            steps {
                dir('services\\reservation-service') {
                    bat 'composer install --no-interaction'
                    bat 'php -d extension=pdo_sqlite -d extension=pdo_mysql vendor\\phpunit\\phpunit\\phpunit'
                }
            }
        }

        stage('Tests API Gateway (Laravel)') {
            steps {
                dir('services\\api-gateway') {
                    bat 'composer install --no-interaction'
                    bat 'php -d extension=pdo_sqlite vendor\\phpunit\\phpunit\\phpunit'
                }
            }
        }

        stage('Migration base (Maven + Liquibase)') {
            steps {
                bat 'mvn liquibase:update "-Dliquibase.url=jdbc:mysql://127.0.0.1:3307/locaouvriers_test"'
            }
        }

        stage('Terraform') {
            steps {
                dir('infra') {
                    bat 'terraform init -input=false'
                    bat 'terraform validate'
                    bat 'terraform plan -input=false'
                }
            }
        }
    }

    post {
        success { echo 'Pipeline termine avec succes.' }
        failure { echo 'Le pipeline a echoue, voir les logs.' }
    }
}
