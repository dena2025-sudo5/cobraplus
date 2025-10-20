import React, { useState, useEffect } from 'react';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Button } from '@/Components/ui/button';
import { Clock, AlertCircle, CheckCircle, XCircle, CreditCard } from 'lucide-react';
import axios from 'axios';

export default function PaymentAlert({ teamId = null, showOnlyExpired = false }) {
    const [payments, setPayments] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        checkPaymentStatus();
        
        // Verificar a cada 30 segundos se há mudanças nos pagamentos
        const interval = setInterval(checkPaymentStatus, 30000);
        return () => clearInterval(interval);
    }, [teamId]);

    const checkPaymentStatus = async () => {
        try {
            const response = await axios.get('/api/payments/status', {
                params: { team_id: teamId }
            });
            
            if (response.data.success) {
                setPayments(response.data.payments || []);
                setError(null);
            }
        } catch (err) {
            console.error('Erro ao verificar status dos pagamentos:', err);
            setError('Não foi possível verificar o status dos pagamentos');
        } finally {
            setIsLoading(false);
        }
    };

    const formatTime = (dateString) => {
        // Usar Intl.DateTimeFormat para obter horário correto em Brasília
        const date = new Date(dateString);
        return new Intl.DateTimeFormat('pt-BR', {
            timeZone: 'America/Sao_Paulo',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }).format(date);
    };

    const formatCurrency = (value) => {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(value);
    };

    const getAlertVariant = (status) => {
        switch (status) {
            case 'expired': return 'destructive';
            case 'pending': return 'default';
            case 'approved': return 'default';
            case 'rejected': return 'destructive';
            default: return 'default';
        }
    };

    const getStatusIcon = (status) => {
        switch (status) {
            case 'expired':
                return <XCircle className="w-4 h-4 text-red-500" />;
            case 'pending':
                return <Clock className="w-4 h-4 text-orange-500" />;
            case 'approved':
                return <CheckCircle className="w-4 h-4 text-green-500" />;
            case 'rejected':
                return <XCircle className="w-4 h-4 text-red-500" />;
            default:
                return <AlertCircle className="w-4 h-4 text-gray-500" />;
        }
    };

    const getStatusText = (status) => {
        switch (status) {
            case 'expired': return 'Expirado';
            case 'pending': return 'Aguardando Pagamento';
            case 'approved': return 'Aprovado';
            case 'rejected': return 'Rejeitado';
            default: return status;
        }
    };

    const getAlertMessage = (payment) => {
        switch (payment.status) {
            case 'expired':
                return `💰 PIX de ${formatCurrency(payment.amount)} expirou em ${formatTime(payment.expires_at)}. Gere um novo PIX para ativar sua assinatura.`;
            case 'pending':
                const expiresAt = new Date(payment.expires_at);
                const now = new Date();
                const timeLeft = expiresAt - now;
                const minutesLeft = Math.floor(timeLeft / (1000 * 60));
                
                if (minutesLeft <= 0) {
                    return `⏰ PIX de ${formatCurrency(payment.amount)} está prestes a expirar ou já expirou. Efetue o pagamento rapidamente!`;
                } else if (minutesLeft < 60) {
                    return `⏰ PIX de ${formatCurrency(payment.amount)} expira em ${minutesLeft} minutos. Efetue o pagamento!`;
                } else {
                    const hoursLeft = Math.floor(minutesLeft / 60);
                    return `⏰ PIX de ${formatCurrency(payment.amount)} expira em ${hoursLeft}h ${minutesLeft % 60}m.`;
                }
            case 'approved':
                return `✅ Pagamento de ${formatCurrency(payment.amount)} foi aprovado! Sua assinatura está ativa.`;
            case 'rejected':
                return `❌ Pagamento de ${formatCurrency(payment.amount)} foi rejeitado. Tente gerar um novo PIX.`;
            default:
                return `ℹ️  Pagamento de ${formatCurrency(payment.amount)} - Status: ${getStatusText(payment.status)}`;
        }
    };

    if (isLoading) return null;
    if (error) return null; // Falha silenciosamente para não interromper a UI

    // Filtrar pagamentos relevantes
    let relevantPayments = payments;
    if (showOnlyExpired) {
        relevantPayments = payments.filter(p => p.status === 'expired');
    } else {
        // Mostrar apenas pending, expired e approved recentes
        relevantPayments = payments.filter(p => 
            ['pending', 'expired', 'rejected'].includes(p.status) ||
            (p.status === 'approved' && new Date(p.updated_at) > new Date(Date.now() - 5 * 60 * 1000)) // Approved nos últimos 5 min
        );
    }

    if (relevantPayments.length === 0) return null;

    return (
        <div className="space-y-3 mb-6">
            {relevantPayments.map((payment) => (
                <Alert 
                    key={payment.id} 
                    variant={getAlertVariant(payment.status)}
                    className="border-l-4"
                >
                    <div className="flex items-start justify-between">
                        <div className="flex items-start gap-3 flex-1">
                            {getStatusIcon(payment.status)}
                            <div className="flex-1">
                                <AlertDescription className="text-sm">
                                    {getAlertMessage(payment)}
                                </AlertDescription>
                                <div className="text-xs text-gray-500 mt-1">
                                    Plano: {payment.description?.replace(/^Assinatura\s+/, '').split(' - ')[0] || 'N/A'}
                                </div>
                            </div>
                        </div>
                        
                        {/* Botões de ação baseados no status */}
                        <div className="flex gap-2 ml-4">
                            {(payment.status === 'expired' || payment.status === 'rejected') && (
                                <Button 
                                    size="sm" 
                                    variant="outline"
                                    onClick={() => window.location.href = route('admin.my-plan')}
                                >
                                    <CreditCard className="w-4 h-4 mr-1" />
                                    Gerar Novo PIX
                                </Button>
                            )}
                            
                            {payment.status === 'pending' && payment.qr_code && (
                                <Button 
                                    size="sm" 
                                    variant="outline"
                                    onClick={() => {
                                        // Copiar código PIX para clipboard
                                        navigator.clipboard.writeText(payment.qr_code);
                                        // TODO: Mostrar toast de confirmação
                                        alert('Código PIX copiado para área de transferência!');
                                    }}
                                >
                                    📋 Copiar PIX
                                </Button>
                            )}
                        </div>
                    </div>
                </Alert>
            ))}
        </div>
    );
}