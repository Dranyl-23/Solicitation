import type { PaymentChannelType } from '@/types/domain'

export type DonorSourceApp = 'gcash' | 'maya'

export type TransferRouteKey = `${DonorSourceApp}->${PaymentChannelType}`

export interface TransferStep {
  number: string
  title: string
  menuTag?: string
  detail: string
  showRecipientSnapshot?: boolean
}

export interface TransferGuideDefinition {
  key: TransferRouteKey
  source: DonorSourceApp
  destination: PaymentChannelType
  sourceLabel: string
  destinationDefaultLabel: string
  railBadge: string
  menuPath: string[]
  summary: string
  fee: string
  feeNote: string
  limit: string
  processingTime: string
  accountRequirement: string
  showMayaDistinction: boolean
  mayaDistinctionTip?: string
  steps: TransferStep[]
  warningTitle: string
  warningPoints: string[]
  receiptTitle: string
  receiptSteps: string[]
  referenceLabel: string
  officialHelpName: string
  officialHelpUrl: string
}

export function detectMayaAccountKind(
  accountNumber: string | null | undefined,
  bankName: string | null | undefined,
  methodName: string | null | undefined,
): 'maya_wallet' | 'maya_savings' | 'unknown' {
  const combinedLabel = `${bankName ?? ''} ${methodName ?? ''}`.toLowerCase()
  if (combinedLabel.includes('savings') || combinedLabel.includes('maya bank')) {
    return 'maya_savings'
  }
  const digits = (accountNumber ?? '').replace(/\D/g, '')
  if (/^(09\d{9}|639\d{9})$/.test(digits)) {
    return 'maya_wallet'
  }
  if (digits.length === 12 || digits.length === 10) {
    return 'maya_savings'
  }
  return 'unknown'
}

export const transferGuides: Record<TransferRouteKey, TransferGuideDefinition> = {
  'gcash->bank_transfer': {
    key: 'gcash->bank_transfer',
    source: 'gcash',
    destination: 'bank_transfer',
    sourceLabel: 'GCash',
    destinationDefaultLabel: 'LANDBANK',
    railBadge: 'InstaPay Bank Transfer',
    menuPath: ['Home', 'Transfer', 'Local', 'Landbank', 'Confirm'],
    summary:
      'Send money straight from your GCash app to my LANDBANK account right away using InstaPay.',
    fee: '₱10 – ₱15 per transfer',
    feeNote: 'Standard InstaPay fee shown on the GCash review screen before you confirm.',
    limit: 'Up to ₱50,000 per transfer',
    processingTime: 'Instant',
    accountRequirement: 'Requires a Fully Verified GCash account.',
    showMayaDistinction: false,
    steps: [
      {
        number: '01',
        title: 'Open GCash and tap Transfer',
        menuTag: 'Home → Transfer',
        detail:
          'Log in to your GCash app. On the main screen, tap Transfer (or tap View All and choose Transfer).',
      },
      {
        number: '02',
        title: 'Pick Local banks, then choose Landbank',
        menuTag: 'Local → Landbank of the Philippines',
        detail:
          'Tap Local banks (tap View All if needed) and select Landbank of the Philippines from the list.',
      },
      {
        number: '03',
        title: 'Enter the amount and copy my LANDBANK details',
        menuTag: 'Amount · Name · Account Number',
        detail:
          'Type the amount you want to send, then copy and paste the Account Name and LANDBANK Account Number below.',
        showRecipientSnapshot: true,
      },
      {
        number: '04',
        title: 'Double-check everything and tap Confirm',
        menuTag: 'Send Money → Confirm',
        detail:
          'Check that the bank says Landbank, the name and account number match, and review the InstaPay fee before tapping Confirm.',
      },
      {
        number: '05',
        title: 'Save your GCash receipt photo',
        menuTag: 'Download Receipt',
        detail:
          'Tap Download (or take a screenshot) so the Reference Number, date, and amount are clear, then upload it in the form below.',
      },
    ],
    warningTitle: 'Quick check before tapping Confirm',
    warningPoints: [
      'Make sure the bank is Landbank of the Philippines and double-check every digit of the account number.',
      'Check that your GCash balance can cover both your gift and the small InstaPay fee.',
      'Once confirmed in GCash, bank transfers cannot be canceled by this website.',
    ],
    receiptTitle: 'How to find your GCash receipt & Reference Number',
    receiptSteps: [
      'Tap the Download icon right on the GCash confirmation screen after sending.',
      'Closed it by accident? Open GCash → tap Transactions → tap your Landbank transfer to screenshot the Ref. No. and date.',
    ],
    referenceLabel: 'GCash Reference No. (Ref. No.)',
    officialHelpName: 'GCash Help Center — Bank Transfer',
    officialHelpUrl: 'https://help.gcash.com',
  },

  'maya->bank_transfer': {
    key: 'maya->bank_transfer',
    source: 'maya',
    destination: 'bank_transfer',
    sourceLabel: 'Maya',
    destinationDefaultLabel: 'LANDBANK',
    railBadge: 'InstaPay or PESONet',
    menuPath: ['Home', 'Bank Transfer', 'Landbank', 'InstaPay / PESONet', 'SMS Code'],
    summary:
      'Send money from your Maya Wallet or Maya Savings straight to my LANDBANK account via InstaPay (instant) or PESONet (free).',
    fee: '₱10 – ₱15 (InstaPay) · Free (PESONet)',
    feeNote: 'InstaPay arrives right away; PESONet is usually free (check the review screen first).',
    limit: 'Up to ₱50,000 per transfer (InstaPay)',
    processingTime: 'Instant (InstaPay) · Same or next banking day (PESONet)',
    accountRequirement: 'Requires an Upgraded Maya account.',
    showMayaDistinction: true,
    mayaDistinctionTip:
      'You can send to LANDBANK from either your Maya Wallet (Home → Bank Transfer) or Maya Savings (Savings → Transfer). Both work — just pick whichever balance has your funds.',
    steps: [
      {
        number: '01',
        title: 'Open Maya and tap Bank Transfer',
        menuTag: 'Wallet → Bank Transfer (or Savings → Transfer)',
        detail:
          'Log in to your Upgraded Maya app. Tap Bank Transfer on the Wallet home screen (or go to Savings → Transfer if sending from Maya Savings).',
      },
      {
        number: '02',
        title: 'Choose Landbank of the Philippines',
        menuTag: 'Banks → Landbank',
        detail:
          'Search for and tap Landbank of the Philippines in the list of banks.',
      },
      {
        number: '03',
        title: 'Pick InstaPay or PESONet and paste my details',
        menuTag: 'Transfer Option · Amount · Account Details',
        detail:
          'Choose InstaPay for instant sending (up to ₱50,000) or PESONet for free banking-day transfer, then enter your amount and copy my LANDBANK details below.',
        showRecipientSnapshot: true,
      },
      {
        number: '04',
        title: 'Review and enter your 6-digit SMS code (OTP)',
        menuTag: 'Continue → Transfer Now → OTP',
        detail:
          'Tap Continue, double-check the Account Name, Account Number, and fee, then tap Transfer Now / Send and type the SMS code Maya texts you.',
      },
      {
        number: '05',
        title: 'Screenshot your Maya receipt & Reference ID',
        menuTag: 'Transactions → Reference ID',
        detail:
          'Take a screenshot showing the Reference ID, amount, and date, then upload it in Step 2 below.',
      },
    ],
    warningTitle: 'Quick check before entering your SMS code',
    warningPoints: [
      'Confirm the bank is Landbank of the Philippines and every digit of the account number is right.',
      'If you choose PESONet, the bank sends it on the same or next banking day — your gift stays Awaiting Verification until it arrives in my account.',
      'Never share your Maya OTP or password with anyone. This website will never ask for them.',
    ],
    receiptTitle: 'How to find your Maya receipt & Reference ID',
    receiptSteps: [
      'Take a screenshot of the Maya success screen right after confirming.',
      'Need to find it later? In Maya Wallet, go to Wallet → Transactions → See All → tap the transfer to see its Reference ID.',
      'Sent from Maya Savings? Open Savings → scroll to Transaction History → tap the transfer.',
    ],
    referenceLabel: 'Maya Reference ID',
    officialHelpName: 'Maya Support Center — Bank Transfer',
    officialHelpUrl: 'https://support.maya.ph',
  },

  'gcash->gcash': {
    key: 'gcash->gcash',
    source: 'gcash',
    destination: 'gcash',
    sourceLabel: 'GCash',
    destinationDefaultLabel: 'GCash',
    railBadge: 'Express Send · Free',
    menuPath: ['Home', 'Send', 'Express Send', 'Check Name', 'Send'],
    summary:
      'Send straight from your GCash app to my GCash wallet with zero transfer fees using Express Send (or scan my QR code).',
    fee: 'Free (₱0)',
    feeNote: 'Regular GCash-to-GCash transfers via Express Send have no fee.',
    limit: 'Depends on your GCash wallet limit',
    processingTime: 'Instant',
    accountRequirement: 'Works with regular GCash accounts within your monthly wallet limit.',
    showMayaDistinction: false,
    steps: [
      {
        number: '01',
        title: 'Open GCash and tap Send',
        menuTag: 'Home → Send',
        detail:
          'Log in to your GCash app and tap Send on the home screen (or tap QR if you want to scan my GCash QR code below).',
      },
      {
        number: '02',
        title: 'Tap Express Send',
        menuTag: 'Send → Express Send',
        detail:
          'Choose Express Send for direct GCash-to-GCash transfers.',
      },
      {
        number: '03',
        title: 'Enter my GCash number and your amount',
        menuTag: 'Mobile Number · Amount · Next',
        detail:
          'Copy and paste the 11-digit GCash number below, enter your amount in PHP, add an optional note, and tap Next.',
        showRecipientSnapshot: true,
      },
      {
        number: '04',
        title: 'Check the masked name and tap Send',
        menuTag: 'Check Name → Send',
        detail:
          'GCash shows a partially hidden version of my name before sending. Make sure the initials match my name before tapping Send.',
      },
      {
        number: '05',
        title: 'Save your receipt and Reference Number',
        menuTag: 'Download Receipt',
        detail:
          'Tap Download (or screenshot the receipt) so the Ref. No., amount, and date are easy to read, then upload it below.',
      },
    ],
    warningTitle: 'Check the recipient name before tapping Send',
    warningPoints: [
      'GCash previews my initials before you send — stop right away if the name does not match.',
      'Double-check all 11 digits of the GCash mobile number (09XX XXX XXXX).',
      'Express Send transfers go through instantly and cannot be undone once confirmed.',
    ],
    receiptTitle: 'How to find your GCash receipt',
    receiptSteps: [
      'Tap the Download icon at the top-right of the confirmation screen to save the receipt image.',
      'Missed it? Open GCash → tap Transactions → tap your Express Send entry to screenshot the Ref. No. and date.',
    ],
    referenceLabel: 'GCash Express Send Ref. No.',
    officialHelpName: 'GCash Help Center — Express Send',
    officialHelpUrl: 'https://help.gcash.com',
  },

  'maya->maya': {
    key: 'maya->maya',
    source: 'maya',
    destination: 'maya',
    sourceLabel: 'Maya',
    destinationDefaultLabel: 'Maya',
    railBadge: 'Maya Send Money · Free',
    menuPath: ['Home', 'Send Money', 'Mobile Number', 'Continue', 'Send'],
    summary:
      'Send straight from your Maya Wallet to my Maya Wallet for free using Send Money.',
    fee: 'Free (₱0)',
    feeNote: 'Maya Wallet to Maya Wallet transfers via Send Money are free.',
    limit: 'Depends on your Upgraded Maya limit',
    processingTime: 'Instant',
    accountRequirement: 'Requires an Upgraded Maya account (Basic accounts cannot send money yet).',
    showMayaDistinction: true,
    mayaDistinctionTip:
      'Use “Send Money” ONLY for a Maya Wallet (11-digit mobile number 09XX...). If the account below is a 12-digit Maya Savings number instead, use Bank Transfer → Maya Bank, Inc.',
    steps: [
      {
        number: '01',
        title: 'Open Maya and tap Send Money',
        menuTag: 'Wallet → Send Money',
        detail:
          'Log in to your Upgraded Maya app and tap Send Money on the Wallet tab (or Scan QR). If your money is in Maya Savings, move it to your Maya Wallet for free first.',
      },
      {
        number: '02',
        title: 'Enter my 11-digit Maya mobile number',
        menuTag: 'Mobile Number (09XX...)',
        detail:
          'Copy and paste my 11-digit Maya mobile number below. (Note: Send Money only works with 11-digit mobile numbers, not 12-digit Maya Savings numbers.)',
        showRecipientSnapshot: true,
      },
      {
        number: '03',
        title: 'Type your amount and tap Continue',
        menuTag: 'Amount → Continue',
        detail:
          'Enter the PHP amount you want to give and an optional note, then tap Continue.',
      },
      {
        number: '04',
        title: 'Check the name and tap Send',
        menuTag: 'Review → Send',
        detail:
          'Make sure the name, mobile number, and amount match the details on this page, then tap Send.',
      },
      {
        number: '05',
        title: 'Screenshot your Maya receipt & Reference ID',
        menuTag: 'Transactions → Reference ID',
        detail:
          'Screenshot the confirmation screen showing the Reference ID and date, then upload it in the form below.',
      },
    ],
    warningTitle: 'Maya Wallet vs. Maya Savings — quick reminder',
    warningPoints: [
      'Maya Wallet uses an 11-digit mobile number (09XX XXX XXXX), while Maya Savings uses a separate 12-digit bank account number.',
      'Check the recipient name shown on the review screen before tapping Send.',
      'Maya Send Money transfers go through right away and cannot be undone once confirmed.',
    ],
    receiptTitle: 'How to find your Maya Send Money receipt',
    receiptSteps: [
      'Take a screenshot of the success screen right after tapping Send.',
      'Need it later? Open Maya → Wallet → Transactions → See All → tap your transfer to see the Reference ID and date.',
    ],
    referenceLabel: 'Maya Reference ID',
    officialHelpName: 'Maya Support Center — Send Money',
    officialHelpUrl: 'https://support.maya.ph',
  },

  'gcash->maya': {
    key: 'gcash->maya',
    source: 'gcash',
    destination: 'maya',
    sourceLabel: 'GCash',
    destinationDefaultLabel: 'Maya',
    railBadge: 'InstaPay (GCash → Maya)',
    menuPath: ['Home', 'Transfer', 'Local', 'Maya Philippines / Maya Bank', 'Confirm'],
    summary:
      'Send from GCash to Maya via InstaPay — pick Maya Philippines, Inc. for a mobile number (09XX...) or Maya Bank, Inc. for a 12-digit Maya Savings number.',
    fee: '₱10 – ₱15 per transfer',
    feeNote: 'Standard InstaPay fee applies when sending from GCash to Maya.',
    limit: 'Up to ₱50,000 per transfer',
    processingTime: 'Instant',
    accountRequirement: 'Requires a Fully Verified GCash account.',
    showMayaDistinction: true,
    mayaDistinctionTip:
      'IMPORTANT: GCash lists TWO Maya options. Choose “Maya Philippines, Inc.” (or “Maya Wallet / PayMaya”) if the number below is an 11-digit mobile number (09XX...). Choose “Maya Bank, Inc.” ONLY if it is a 12-digit Maya Savings number.',
    steps: [
      {
        number: '01',
        title: 'Open GCash and tap Transfer',
        menuTag: 'Home → Transfer',
        detail:
          'Log in to your Fully Verified GCash app and tap Transfer (or View All → Transfer).',
      },
      {
        number: '02',
        title: 'Pick the matching Maya option under Local',
        menuTag: 'Local → Maya Philippines, Inc. vs. Maya Bank, Inc.',
        detail:
          'Tap Local banks. Pick Maya Philippines, Inc. (Maya Wallet) for an 11-digit mobile number (09XX...), OR pick Maya Bank, Inc. only for a 12-digit Maya Savings number.',
      },
      {
        number: '03',
        title: 'Enter the amount and paste my Maya details',
        menuTag: 'Amount · Name · Number',
        detail:
          'Enter your donation amount in PHP and copy-paste my exact Account Name and Number shown below.',
        showRecipientSnapshot: true,
      },
      {
        number: '04',
        title: 'Double-check the Maya option & number, then Confirm',
        menuTag: 'Send Money → Confirm',
        detail:
          'Check that you picked the right Maya option (Maya Philippines vs. Maya Bank), confirm every digit of the number, review the fee, and tap Confirm.',
      },
      {
        number: '05',
        title: 'Save your GCash receipt and Reference Number',
        menuTag: 'Download Receipt',
        detail:
          'Tap Download or take a screenshot showing the Reference Number, date, and amount, then upload it in Step 2 below.',
      },
    ],
    warningTitle: 'Pick the right Maya option in GCash',
    warningPoints: [
      'For an 11-digit mobile number (09XX...), pick Maya Philippines, Inc. / Maya Wallet.',
      'For a 12-digit savings number, pick Maya Bank, Inc. (Maya Savings).',
      'Always double-check the Account Name, Number, and InstaPay fee before tapping Confirm.',
    ],
    receiptTitle: 'How to find your GCash receipt & Reference Number',
    receiptSteps: [
      'Tap Download right on the GCash confirmation screen after sending.',
      'Need it later? Open GCash → tap Transactions → tap your Maya transfer to screenshot its Ref. No. and date.',
    ],
    referenceLabel: 'GCash Reference No. (Ref. No.)',
    officialHelpName: 'GCash Help Center — Transfer to Banks & E-Wallets',
    officialHelpUrl: 'https://help.gcash.com',
  },

  'maya->gcash': {
    key: 'maya->gcash',
    source: 'maya',
    destination: 'gcash',
    sourceLabel: 'Maya',
    destinationDefaultLabel: 'GCash',
    railBadge: 'InstaPay (Maya → GCash)',
    menuPath: ['Home', 'Bank Transfer', 'GCash / G-Xchange', 'InstaPay', 'SMS Code'],
    summary:
      'Send money right away from your Maya Wallet or Maya Savings to my GCash wallet via InstaPay.',
    fee: '₱10 – ₱15 per transfer',
    feeNote: 'Standard InstaPay fee applies (shown before you enter your SMS code).',
    limit: 'Up to ₱50,000 per transfer',
    processingTime: 'Instant',
    accountRequirement: 'Requires an Upgraded Maya account.',
    showMayaDistinction: true,
    mayaDistinctionTip:
      'You can send to GCash from either your Maya Wallet (Wallet → Bank Transfer) or Maya Savings (Savings → Transfer). Just use whichever tab holds your money.',
    steps: [
      {
        number: '01',
        title: 'Open Maya and tap Bank Transfer',
        menuTag: 'Wallet → Bank Transfer (or Savings → Transfer)',
        detail:
          'Log in to your Upgraded Maya app and tap Bank Transfer from the Wallet screen (or Savings → Transfer if sending from Maya Savings).',
      },
      {
        number: '02',
        title: 'Choose GCash (G-Xchange, Inc.)',
        menuTag: 'Bank List → GCash',
        detail:
          'Search for and tap GCash (also listed as G-Xchange, Inc.) in the bank and e-wallet list.',
      },
      {
        number: '03',
        title: 'Enter the amount and my 11-digit GCash number',
        menuTag: 'Amount · GCash Number · Name',
        detail:
          'Enter your donation amount, paste my 11-digit GCash mobile number (09XXXXXXXXX) into the Account Number field, and paste the Account Name below.',
        showRecipientSnapshot: true,
      },
      {
        number: '04',
        title: 'Review details and type your SMS code (OTP)',
        menuTag: 'Continue → Transfer Now → OTP',
        detail:
          'Tap Continue, double-check the GCash number, Account Name, amount, and fee, then tap Transfer Now / Send and enter the 6-digit SMS code.',
      },
      {
        number: '05',
        title: 'Screenshot your Maya receipt & Reference ID',
        menuTag: 'Transactions → Reference ID',
        detail:
          'Take a screenshot showing the Reference ID, amount, and date, then upload it in the form below.',
      },
    ],
    warningTitle: 'Double-check the 11-digit GCash number first',
    warningPoints: [
      'Make sure you selected GCash (G-Xchange, Inc.) and all 11 digits of the 09XX... mobile number match.',
      'Check that your Maya balance covers both your donation and the ₱10–₱15 InstaPay fee.',
      'Once confirmed with your SMS code, InstaPay transfers cannot be canceled by this website.',
    ],
    receiptTitle: 'How to find your Maya receipt & Reference ID',
    receiptSteps: [
      'Take a screenshot of the Maya confirmation screen right after entering your SMS code.',
      'Need it later? Open Maya → Wallet → Transactions → See All (or Savings → Transaction History) → tap the GCash transfer for the Reference ID.',
    ],
    referenceLabel: 'Maya Reference ID',
    officialHelpName: 'Maya Support Center — Transfer to Other Banks & E-Wallets',
    officialHelpUrl: 'https://support.maya.ph',
  },
}
