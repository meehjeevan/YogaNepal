pipeline {
    agent any

    triggers {
        githubPush()
    }

    stages {
        stage('Deploy') {
            when {
                branch 'main'
            }
            steps {
                sh '''
                    rsync -av --delete \
                        --exclude='.git' \
                        --exclude='Jenkinsfile' \
                        --exclude='*.md' \
                        --exclude='docs/' \
                        --exclude='reference/' \
                        --exclude='laravel/' \
                        ./ /var/www/yoganepal/
                '''
                sh 'chmod -R 755 /var/www/yoganepal/'
            }
        }
    }

    post {
        success {
            echo "YogaNepal deployed successfully to /var/www/yoganepal/"
        }
        failure {
            echo "Deployment failed!"
        }
    }
}
