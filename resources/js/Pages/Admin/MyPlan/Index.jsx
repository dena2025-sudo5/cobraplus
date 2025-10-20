import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { CheckCircle, Star, ArrowUp, CreditCard, Calendar, Users } from 'lucide-react';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import PaymentAlert from '@/Components/PaymentAlert';

export default function MyPlanIndex({ 
    auth, 
    currentSubscription, 
    currentPlan, 
    availablePlans, 
    upgradePlans, 
    team 
}) {
    const [selectedPlan, setSelectedPlan] = useState(null);
    const form = useForm({
        plan_id: null
    });

    const handleUpgrade = (planId) => {
        console.log('🔄 FRONTEND: handleUpgrade chamado', { planId, formData: form.data });
        
        console.log('🔄 FRONTEND: form antes da atualização', form);
        
        form.plan_id = planId;
        console.log('🔄 FRONTEND: form após atualização', form);
        
        const upgradeRoute = route('admin.my-plan.upgrade');
        console.log('🔄 FRONTEND: rota de upgrade', upgradeRoute);
        
        console.log('🔄 FRONTEND: iniciando POST request');
        form.post(upgradeRoute, {
            onStart: () => {
                console.log('✅ FRONTEND: POST request iniciado');
            },
            onSuccess: (response) => {
                console.log('✅ FRONTEND: POST request bem-sucedido', response);
            },
            onError: (errors) => {
                console.error('❌ FRONTEND: Erro no POST request', errors);
            },
            onFinish: () => {
                console.log('🏁 FRONTEND: POST request finalizado');
            }
        });
    };

    const formatPrice = (price) => {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(price);
    };

    const formatDate = (date) => {
        return new Date(date).toLocaleDateString('pt-BR');
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex justify-between items-center">
                    <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                        Meu Plano
                    </h2>
                    <Button 
                        variant="outline" 
                        onClick={() => window.location.href = route('admin.my-plan.history')}
                    >
                        <Calendar className="w-4 h-4 mr-2" />
                        Histórico
                    </Button>
                </div>
            }
        >
            <Head title="Meu Plano" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    
                    {/* Alertas de Pagamento */}
                    <PaymentAlert teamId={team?.id} />
                    
                    {/* Plano Atual */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Star className="w-5 h-5 text-yellow-500" />
                                Plano Atual
                            </CardTitle>
                            <CardDescription>
                                Informações sobre sua assinatura atual
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {currentPlan ? (
                                <div className="grid md:grid-cols-2 gap-6">
                                    <div>
                                        <h3 className="text-2xl font-bold text-gray-900 mb-2">
                                            {currentPlan.name}
                                        </h3>
                                        <p className="text-gray-600 mb-4">
                                            {currentPlan.description}
                                        </p>
                                        <div className="flex items-center gap-2 mb-4">
                                            <span className="text-3xl font-bold text-green-600">
                                                {formatPrice(currentPlan.price)}
                                            </span>
                                            <span className="text-gray-500">/{currentPlan.billing_cycle}</span>
                                        </div>
                                        <Badge 
                                            variant={currentSubscription?.status === 'active' ? 'default' : 'secondary'}
                                            className="mb-4"
                                        >
                                            {currentSubscription?.status === 'active' ? 'Ativo' : 'Inativo'}
                                        </Badge>
                                    </div>
                                    <div>
                                        <h4 className="font-semibold mb-3">Recursos Inclusos:</h4>
                                        <ul className="space-y-2">
                                            {currentPlan.features && JSON.parse(currentPlan.features).map((feature, index) => (
                                                <li key={index} className="flex items-center gap-2">
                                                    <CheckCircle className="w-4 h-4 text-green-500" />
                                                    <span className="text-sm">{feature}</span>
                                                </li>
                                            ))}
                                        </ul>
                                        {currentSubscription && (
                                            <div className="mt-4 pt-4 border-t">
                                                <p className="text-sm text-gray-600">
                                                    <strong>Início:</strong> {formatDate(currentSubscription.start_date)}
                                                </p>
                                                {currentSubscription.end_date && (
                                                    <p className="text-sm text-gray-600">
                                                        <strong>Vencimento:</strong> {formatDate(currentSubscription.end_date)}
                                                    </p>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            ) : (
                                <Alert>
                                    <AlertDescription>
                                        Você não possui um plano ativo no momento. 
                                        Escolha um dos planos disponíveis abaixo para começar.
                                    </AlertDescription>
                                </Alert>
                            )}
                        </CardContent>
                    </Card>

                    {/* Planos de Upgrade */}
                    {upgradePlans.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <ArrowUp className="w-5 h-5 text-blue-500" />
                                    Planos de Upgrade Disponíveis
                                </CardTitle>
                                <CardDescription>
                                    Faça upgrade para desbloquear mais recursos
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                                    {upgradePlans.map((plan) => (
                                        <Card key={plan.id} className="relative border-2 hover:border-blue-500 transition-colors">
                                            <CardHeader>
                                                <CardTitle className="text-lg">{plan.name}</CardTitle>
                                                <CardDescription>{plan.description}</CardDescription>
                                            </CardHeader>
                                            <CardContent>
                                                <div className="mb-4">
                                                    <span className="text-2xl font-bold text-blue-600">
                                                        {formatPrice(plan.price)}
                                                    </span>
                                                    <span className="text-gray-500">/{plan.billing_cycle}</span>
                                                </div>
                                                
                                                {plan.features && (
                                                    <ul className="space-y-1 mb-4">
                                                        {JSON.parse(plan.features).slice(0, 4).map((feature, index) => (
                                                            <li key={index} className="flex items-center gap-2 text-sm">
                                                                <CheckCircle className="w-3 h-3 text-green-500" />
                                                                <span>{feature}</span>
                                                            </li>
                                                        ))}
                                                        {JSON.parse(plan.features).length > 4 && (
                                                            <li className="text-sm text-gray-500">
                                                                +{JSON.parse(plan.features).length - 4} recursos adicionais
                                                            </li>
                                                        )}
                                                    </ul>
                                                )}
                                                
                                                <Button 
                                                    onClick={() => handleUpgrade(plan.id)}
                                                    disabled={form.processing}
                                                    className="w-full"
                                                >
                                                    <CreditCard className="w-4 h-4 mr-2" />
                                                    {form.processing ? 'Processando...' : 'Solicitar Upgrade'}
                                                </Button>
                                            </CardContent>
                                        </Card>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Informações da Equipe */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Users className="w-5 h-5 text-purple-500" />
                                Informações da Equipe
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid md:grid-cols-2 gap-4">
                                <div>
                                    <p className="text-sm text-gray-600">Nome da Equipe</p>
                                    <p className="font-semibold">{team?.name}</p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Criada em</p>
                                    <p className="font-semibold">{team?.created_at ? formatDate(team.created_at) : 'N/A'}</p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}