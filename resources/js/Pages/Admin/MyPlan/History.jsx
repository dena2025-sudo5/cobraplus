import React from 'react';
import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { ArrowLeft, Calendar, CreditCard, Clock } from 'lucide-react';
import { Alert, AlertDescription } from '@/Components/ui/alert';

export default function MyPlanHistory({ auth, subscriptions, team }) {
    const formatPrice = (price) => {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(price);
    };

    const formatDate = (date) => {
        return new Date(date).toLocaleDateString('pt-BR', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    };

    const formatDateTime = (date) => {
        return new Date(date).toLocaleString('pt-BR');
    };

    const getStatusBadge = (status) => {
        const statusConfig = {
            'active': { variant: 'default', label: 'Ativo' },
            'inactive': { variant: 'secondary', label: 'Inativo' },
            'cancelled': { variant: 'destructive', label: 'Cancelado' },
            'expired': { variant: 'outline', label: 'Expirado' },
            'pending': { variant: 'secondary', label: 'Pendente' }
        };

        const config = statusConfig[status] || { variant: 'secondary', label: status };
        return <Badge variant={config.variant}>{config.label}</Badge>;
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex justify-between items-center">
                    <div className="flex items-center gap-4">
                        <Button 
                            variant="outline" 
                            size="sm"
                            onClick={() => window.location.href = route('admin.my-plan')}
                        >
                            <ArrowLeft className="w-4 h-4 mr-2" />
                            Voltar
                        </Button>
                        <h2 className="font-semibold text-xl text-gray-800 leading-tight">
                            Histórico de Assinaturas
                        </h2>
                    </div>
                </div>
            }
        >
            <Head title="Histórico de Assinaturas" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    
                    {/* Informações da Equipe */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Calendar className="w-5 h-5 text-blue-500" />
                                Histórico de Assinaturas - {team?.name}
                            </CardTitle>
                            <CardDescription>
                                Visualize todas as assinaturas e mudanças de plano da sua equipe
                            </CardDescription>
                        </CardHeader>
                    </Card>

                    {/* Lista de Assinaturas */}
                    {subscriptions && subscriptions.length > 0 ? (
                        <div className="space-y-4">
                            {subscriptions.map((subscription, index) => (
                                <Card key={subscription.id} className="relative">
                                    <CardHeader>
                                        <div className="flex justify-between items-start">
                                            <div>
                                                <CardTitle className="text-lg">
                                                    {subscription.plan?.name || 'Plano Removido'}
                                                </CardTitle>
                                                <CardDescription>
                                                    {subscription.plan?.description || 'Descrição não disponível'}
                                                </CardDescription>
                                            </div>
                                            <div className="text-right">
                                                {getStatusBadge(subscription.status)}
                                                {index === 0 && subscription.status === 'active' && (
                                                    <Badge variant="outline" className="ml-2">
                                                        Atual
                                                    </Badge>
                                                )}
                                            </div>
                                        </div>
                                    </CardHeader>
                                    <CardContent>
                                        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div>
                                                <p className="text-sm text-gray-600 mb-1">Preço</p>
                                                <p className="font-semibold flex items-center gap-1">
                                                    <CreditCard className="w-4 h-4" />
                                                    {subscription.plan ? formatPrice(subscription.plan.price) : 'N/A'}
                                                    {subscription.plan && (
                                                        <span className="text-sm text-gray-500">
                                                            /{subscription.plan.billing_cycle}
                                                        </span>
                                                    )}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600 mb-1">Data de Início</p>
                                                <p className="font-semibold flex items-center gap-1">
                                                    <Clock className="w-4 h-4" />
                                                    {formatDate(subscription.start_date)}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600 mb-1">Data de Término</p>
                                                <p className="font-semibold">
                                                    {subscription.end_date ? formatDate(subscription.end_date) : 'Indefinido'}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-sm text-gray-600 mb-1">Criado em</p>
                                                <p className="font-semibold text-sm">
                                                    {formatDateTime(subscription.created_at)}
                                                </p>
                                            </div>
                                        </div>
                                        
                                        {subscription.plan?.features && (
                                            <div className="mt-4 pt-4 border-t">
                                                <p className="text-sm font-medium text-gray-700 mb-2">Recursos inclusos:</p>
                                                <div className="flex flex-wrap gap-2">
                                                    {JSON.parse(subscription.plan.features).map((feature, featureIndex) => (
                                                        <Badge key={featureIndex} variant="outline" className="text-xs">
                                                            {feature}
                                                        </Badge>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    ) : (
                        <Card>
                            <CardContent className="py-12">
                                <Alert>
                                    <Calendar className="w-4 h-4" />
                                    <AlertDescription>
                                        Nenhuma assinatura encontrada para esta equipe.
                                        <br />
                                        <Button 
                                            variant="link" 
                                            className="p-0 h-auto mt-2"
                                            onClick={() => window.location.href = route('admin.my-plan')}
                                        >
                                            Visualizar planos disponíveis
                                        </Button>
                                    </AlertDescription>
                                </Alert>
                            </CardContent>
                        </Card>
                    )}

                    {/* Resumo */}
                    {subscriptions && subscriptions.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-lg">Resumo</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="grid md:grid-cols-3 gap-4 text-center">
                                    <div>
                                        <p className="text-2xl font-bold text-blue-600">
                                            {subscriptions.length}
                                        </p>
                                        <p className="text-sm text-gray-600">Total de Assinaturas</p>
                                    </div>
                                    <div>
                                        <p className="text-2xl font-bold text-green-600">
                                            {subscriptions.filter(s => s.status === 'active').length}
                                        </p>
                                        <p className="text-sm text-gray-600">Assinaturas Ativas</p>
                                    </div>
                                    <div>
                                        <p className="text-2xl font-bold text-gray-600">
                                            {subscriptions.filter(s => s.status !== 'active').length}
                                        </p>
                                        <p className="text-sm text-gray-600">Assinaturas Inativas</p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}