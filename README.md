# TweakwiseHyva
Hyvä Themes Compatibility module for [Tweakwise_Magento2Tweakwise](https://github.com/Tweakwise/Magento2Tweakwise) 

## Installation

- `composer require tweakwise/magento2-tweakwise-hyva`
- `bin/magento setup:upgrade`

## AI Shopping Assistant

The Tweakwise AI Shopping Assistant is rendered at the top of the Hyvä layered navigation on category and search pages.
It uses the configuration and backend of Tweakwise_Magento2Tweakwise (`Tweakwise > AI Shopping Assistant > Enabled`)
and is only shown when the assistant is also enabled for the filter template in Tweakwise.
Rebuild the Hyvä theme styles after installing or updating this module, so its Tailwind classes are included.

## Contributors
If you want to create a pull request as a contributor, use the guidelines of semantic-release. semantic-release automates the whole package release workflow including: determining the next version number, generating the release notes, and publishing the package.
By adhering to the commit message format, a release is automatically created with the commit messages as release notes. Follow the guidelines as described in: https://github.com/semantic-release/semantic-release?tab=readme-ov-file#commit-message-format.
