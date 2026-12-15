import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { parentService } from '../../services/parentService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Bell, CheckCheck, Clock, Check } from 'lucide-react';

export const ParentNotificationsPage: React.FC = () => {
  const queryClient = useQueryClient();
  const [page, setPage] = useState(1);
  const { success, error: toastError } = useToast();

  const {
    data: notifData,
    isLoading,
    isError,
    error,
    refetch,
  } = useQuery({
    queryKey: ['notifications-parent', page],
    queryFn: () => parentService.getNotifications(page),
  });

  const notifications = notifData?.data || [];
  const currentPage = notifData?.current_page ?? notifData?.meta?.current_page ?? page;
  const lastPage = notifData?.last_page ?? notifData?.meta?.last_page ?? 1;
  const totalItems = notifData?.total ?? notifData?.meta?.total ?? notifications.length;

  const handleMarquerLue = async (id: string) => {
    try {
      await parentService.marquerNotificationLue(id);
      success('Notification marquée comme lue.');
      queryClient.invalidateQueries({ queryKey: ['notifications-parent'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-parent'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la mise à jour.');
    }
  };

  const handleToutLire = async () => {
    try {
      await parentService.marquerToutesNotificationsLues();
      success('Toutes les notifications ont été marquées comme lues.');
      queryClient.invalidateQueries({ queryKey: ['notifications-parent'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-parent'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la mise à jour.');
    }
  };

  if (isLoading) {
    return (
      <div className="flex justify-center items-center py-24">
        <Spinner size="lg" />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur lors du chargement des notifications"
        message={(error as any)?.message || 'Impossible de récupérer vos notifications.'}
        onRetry={() => refetch()}
      />
    );
  }

  const hasUnread = notifications.some((n: any) => !n.read_at);

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Notifications et Alertes</h2>
          <p className="text-xs text-slate-500 mt-1">
            Historique des relances de paiement, alertes d'absences et publications de bulletins.
          </p>
        </div>

        {hasUnread && (
          <Button variant="outline" size="sm" onClick={handleToutLire}>
            <CheckCheck className="w-3.5 h-3.5" />
            Tout marquer comme lu
          </Button>
        )}
      </div>

      {notifications.length === 0 ? (
        <EmptyState
          title="Aucune notification"
          description="Vous n'avez reçu aucune alerte ou notification pour l'instant."
        />
      ) : (
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm divide-y divide-slate-100 overflow-hidden">
          {notifications.map((n: any) => {
            const isRead = Boolean(n.read_at);
            const data = n.data || {};
            const type = data.type || 'information';
            const message = data.message || 'Nouvelle notification';
            const dateStr = n.created_at ? new Date(n.created_at).toLocaleDateString('fr-FR', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
            }) : '—';

            return (
              <div
                key={n.id}
                className={`p-4 flex items-start justify-between gap-4 transition-colors ${
                  !isRead ? 'bg-primary-50/20' : 'hover:bg-slate-50/70'
                }`}
              >
                <div className="flex items-start gap-3">
                  <div
                    className={`w-9 h-9 rounded-full flex items-center justify-center shrink-0 mt-0.5 ${
                      !isRead
                        ? 'bg-primary-100 text-primary-700'
                        : 'bg-slate-100 text-slate-500'
                    }`}
                  >
                    <Bell className="w-4 h-4" />
                  </div>

                  <div>
                    <div className="flex items-center gap-2">
                      <span className="text-xs font-bold text-slate-900">{message}</span>
                      <Badge variant={!isRead ? 'info' : 'neutral'}>
                        {({
                          bulletin_publie: 'Bulletin publié',
                          absence_seuil: 'Alerte absences',
                          relance_paiement: 'Relance scolarité',
                          paiement_recu: 'Paiement reçu',
                          evaluation_publiee: 'Notes publiées',
                        } as Record<string, string>)[type] || type.replace(/_/g, ' ')}
                      </Badge>
                    </div>

                    {data.details && (
                      <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                        {data.details}
                      </p>
                    )}

                    <div className="flex items-center gap-2 text-[11px] text-slate-400 mt-1.5">
                      <Clock className="w-3 h-3" />
                      <span>{dateStr}</span>
                      {data.eleve_nom && (
                        <span>· Concerne : <strong className="text-slate-600">{data.eleve_nom}</strong></span>
                      )}
                    </div>
                  </div>
                </div>

                {!isRead && (
                  <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => handleMarquerLue(n.id)}
                    className="text-xs text-slate-500 hover:text-slate-800 shrink-0"
                  >
                    <Check className="w-3.5 h-3.5" />
                    Marquer lu
                  </Button>
                )}
              </div>
            );
          })}
        </div>
      )}

      {lastPage > 1 && (
        <div className="flex items-center justify-between pt-2 text-xs text-slate-600">
          <span>
            Page {currentPage} sur {lastPage} ({totalItems} notifications)
          </span>
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              Précédent
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage >= lastPage}
              onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
            >
              Suivant
            </Button>
          </div>
        </div>
      )}
    </div>
  );
};
