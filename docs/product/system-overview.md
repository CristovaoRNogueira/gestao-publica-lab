# Visão Sistêmica e Perfis

O produto se baseia no princípio de que um **Usuário** é uma identidade humana autônoma (Single Sign-On Global) que se junta a uma **Organização (Tenant)** sob aprovação mútua.

## 1. Perfil Pessoal (Fase 4.1)
- Cada usuário possui um perfil pessoal onde edita o próprio Nome e Senha.
- O e-mail não é livremente editável, pois representa a chave de recuperação (Recovery Link) e identidade principal.
- Recuperação de senha é exposta claramente no componente de Login (Forgot Password flow).

## 2. Módulo de Convites (Invitations)
- Usuários novos são chamados por administradores através do e-mail.
- O fluxo de convite gera um status `PENDING`, até que o convidado conclua seu _onboarding_ ou aceite o vínculo ativo.
- O aceite do convite transforma a intenção na entidade rica `Membership`, conferindo acesso real aos dados.

## 3. Organization Units (Hierarquia)
As organizações são segmentadas em **Unidades**.
- Permitem que diferentes secretarias (ex: Saúde, Educação) isolem suas métricas e quadros hierárquicos sem necessidade de multi-tenancy interno severo.
- Cada Unidade tem um Gerente que tem permissão natural para supervisionar ações e processos do próprio nível (superando as permissões limitadas dos membros simples, sem conferir poderes absolutos de Tenant Admin).
