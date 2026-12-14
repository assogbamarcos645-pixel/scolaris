import React, { ButtonHTMLAttributes } from 'react';
import { cn } from '../../utils/cn';
import { Spinner } from './Spinner';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'outline' | 'danger' | 'ghost';
  size?: 'sm' | 'md' | 'lg';
  isLoading?: boolean;
}

export const Button: React.FC<ButtonProps> = ({
  children,
  className,
  variant = 'primary',
  size = 'md',
  isLoading = false,
  disabled,
  ...props
}) => {
  const baseStyles =
    'inline-flex items-center justify-center rounded-[10px] transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#355CF5]/40 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed select-none';

  const variantStyles = {
    primary: 'bg-[#355CF5] text-white font-semibold hover:bg-[#2329A8]',
    secondary: 'bg-[#F2E7E1] text-[#2329A8] font-medium hover:bg-[#e5d4cb]',
    outline: 'border border-[#dccbc2] bg-white text-[#181b2e] font-medium hover:border-[#355CF5]/50 hover:bg-[#faf6f3]',
    danger: 'bg-[#FF6624] text-white font-semibold hover:bg-[#d94e12]',
    ghost: 'bg-transparent text-[#5a607a] font-medium hover:bg-[#F2E7E1]/70 hover:text-[#2329A8]',
  };

  const sizeStyles = {
    sm: 'text-xs px-3 py-1.5 min-h-[34px] gap-1.5',
    md: 'text-sm px-4 py-2 min-h-[40px] gap-2',
    lg: 'text-sm px-5 py-2.5 min-h-[44px] gap-2',
  };

  return (
    <button
      className={cn(baseStyles, variantStyles[variant], sizeStyles[size], className)}
      disabled={disabled || isLoading}
      {...props}
    >
      {isLoading && <Spinner size="sm" className="border-t-current" />}
      {children}
    </button>
  );
};
