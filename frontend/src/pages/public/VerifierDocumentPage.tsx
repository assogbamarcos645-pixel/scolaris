import React from 'react';
import { useParams, Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { parentService, DocumentVerificationData } from '../../services/parentService';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ScolarisLogo } from '../../components/ui/ScolarisLogo';
import { ShieldCheck, ShieldAlert, ArrowLeft } from 'lucide-react';

export const VerifierDocumentPage: React.FC = () => {
  const { jeton } = useParams<{ jeton: string }>();

  const { data, isLoading, isError, error } = useQuery<DocumentVerificationData>({
    queryKey: ['verifier-document', jeton],
    queryFn: () => parentService.verifierDocument(jeton || ''),
    enabled: Boolean(jeton),
    retry: false,
  });

  if (isLoading) {
    return (
      <div className="min-h-screen bg-[#faf6f3] flex flex-col items-center justify-center p-4">
        <Spinner size="lg" />
        <p className="text-xs text-[#5a607a] mt-3 font-medium">
          Vérification cryptographique du document en cours...
        </p>
      </div>
    );
  }

  const isValide = data?.statut ? data.statut === 'valide' : Boolean(data?.valide);
  const reference = (data as any)?.numero || data?.reference || jeton;
  const classeLabel = (data as any)?.classe || data?.eleve?.classe;
  const etablissementInfo = data?.etablissement?.ville || (data?.etablissement as any)?.code;

  return (
    <div className="min-h-screen bg-[#faf6f3] flex flex-col justify-between py-10 px-4 sm:px-6 lg:px-8">
      <div className="max-w-xl mx-auto w-full space-y-6">
        {/* En-tête de marque Scolaris */}
        <div className="text-center">
          <div className="inline-flex items-center justify-center mb-3">
            <ScolarisLogo size="md" theme="light" />
          </div>
          <h1 className="font-display text-xl font-extrabold text-[#2329A8] tracking-tight">
            Scolaris Authentification
          </h1>
          <p className="text-xs text-[#5a607a] mt-1">
            Service public de vérification des certificats, attestations, bulletins et documents scolaires.
          </p>
        </div>

        {/* Résultat du contrôle */}
        {isError || !isValide ? (
          <div className="bg-white border border-[#ffd4c2] rounded-2xl shadow-sm p-6 text-center space-y-4">
            <div className="w-16 h-16 rounded-full bg-[#fff1eb] text-[#FF6624] flex items-center justify-center mx-auto">
              <ShieldAlert className="w-8 h-8" />
            </div>

            <div>
              <h2 className="text-lg font-bold text-[#9a3412]">Document Non Authentifié ou Révoqué</h2>
              <p className="text-xs text-[#5a607a] mt-1.5 max-w-md mx-auto leading-relaxed">
                {(error as any)?.message ||
                  data?.message ||
                  "Le jeton numérique scanné ne correspond à aucun document scolaire valide émis par un établissement certifié, ou ce document a fait l'objet d'une révocation administrative."}
              </p>
            </div>

            <div className="pt-4 border-t border-[#F2E7E1] flex justify-center">
              <Link to="/connexion">
                <Button variant="outline" size="sm">
                  <ArrowLeft className="w-3.5 h-3.5" />
                  Retour à l&apos;accueil
                </Button>
              </Link>
            </div>
          </div>
        ) : (
          <div className="bg-white border border-[#e5d8d0] rounded-2xl shadow-sm overflow-hidden">
            {/* Bannière de conformité Scolaris */}
            <div className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] p-6 text-white text-center">
              <div className="w-14 h-14 rounded-full bg-white/15 text-[#EE9B29] flex items-center justify-center mx-auto mb-3 backdrop-blur-xs">
                <ShieldCheck className="w-8 h-8" />
              </div>
              <Badge variant="success" className="bg-emerald-500/90 text-white border-none text-xs px-3 py-1">
                Document Officiel Conforme
              </Badge>
              <h2 className="font-display text-lg font-bold mt-2">Authenticité Certifiée</h2>
              <p className="text-xs text-white/80 mt-1">
                Réf : <span className="font-mono font-semibold text-white">{reference}</span>
              </p>
            </div>

            {/* Corps du document certifié */}
            <div className="p-6 space-y-5 text-xs">
              <div className="space-y-2">
                <span className="text-[11px] font-bold text-[#2329A8] uppercase tracking-wider">
                  Nature de la pièce
                </span>
                <div className="p-3 bg-[#faf6f3] border border-[#e5d8d0] rounded-xl space-y-1">
                  <div className="flex justify-between gap-2">
                    <span className="text-[#5a607a]">Type de document :</span>
                    <span className="font-bold text-[#181b2e] capitalize">
                      {data?.type?.replace(/_/g, ' ') || 'Document scolaire officiel'}
                    </span>
                  </div>
                  {data?.date_emission && (
                    <div className="flex justify-between gap-2">
                      <span className="text-[#5a607a]">Date d&apos;émission :</span>
                      <span className="font-semibold text-[#181b2e]">{data.date_emission}</span>
                    </div>
                  )}
                </div>
              </div>

              {data?.eleve && (
                <div className="space-y-2">
                  <span className="text-[11px] font-bold text-[#2329A8] uppercase tracking-wider">
                    Titulaire du document
                  </span>
                  <div className="p-3 bg-[#faf6f3] border border-[#e5d8d0] rounded-xl space-y-1">
                    <div className="flex justify-between gap-2">
                      <span className="text-[#5a607a]">Nom &amp; Prénoms :</span>
                      <span className="font-bold text-[#181b2e]">
                        {data.eleve.nom} {data.eleve.prenoms}
                      </span>
                    </div>
                    {data.eleve.matricule && (
                      <div className="flex justify-between gap-2">
                        <span className="text-[#5a607a]">Matricule national :</span>
                        <span className="font-mono font-bold text-[#2329A8]">{data.eleve.matricule}</span>
                      </div>
                    )}
                    {classeLabel && (
                      <div className="flex justify-between gap-2">
                        <span className="text-[#5a607a]">Classe :</span>
                        <span className="font-semibold text-[#181b2e]">{classeLabel}</span>
                      </div>
                    )}
                  </div>
                </div>
              )}

              {data?.etablissement && (
                <div className="space-y-2">
                  <span className="text-[11px] font-bold text-[#2329A8] uppercase tracking-wider">
                    Établissement émetteur
                  </span>
                  <div className="p-3 bg-[#faf6f3] border border-[#e5d8d0] rounded-xl space-y-1">
                    <div className="flex justify-between gap-2">
                      <span className="text-[#5a607a]">Établissement :</span>
                      <span className="font-bold text-[#181b2e]">{data.etablissement.nom}</span>
                    </div>
                    {etablissementInfo && (
                      <div className="flex justify-between gap-2">
                        <span className="text-[#5a607a]">Code / Ville :</span>
                        <span className="font-semibold text-[#181b2e]">{etablissementInfo}</span>
                      </div>
                    )}
                  </div>
                </div>
              )}

              <div className="pt-3 border-t border-[#F2E7E1] flex justify-center">
                <Link to="/connexion">
                  <Button variant="outline" size="sm">
                    <ArrowLeft className="w-3.5 h-3.5" />
                    Accéder à Scolaris
                  </Button>
                </Link>
              </div>
            </div>
          </div>
        )}
      </div>

      <footer className="text-center text-[11px] text-[#848aa3] mt-8">
        Plateforme Scolaris · Système de signature et vérification numérique sécurisé.
      </footer>
    </div>
  );
};
