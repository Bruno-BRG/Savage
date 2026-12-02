use serde::Serialize;

use crate::game::dice::{Dice, DieRoll, ExprRoll};

pub const DEFAULT_TARGET: i64 = 4;

#[derive(Debug, Clone, Serialize)]
pub struct TraitResult {
    pub die: i64,
    pub modifier: i64,
    pub target: i64,
    pub r#trait: DieRoll,
    pub wild: Option<DieRoll>,
    #[serde(rename = "extraCheck")]
    pub extra_check: Option<i64>,
    pub total: i64,
    pub critical: bool,
    pub success: bool,
    pub raises: i64,
    pub outcome: String,
}

#[derive(Debug, Clone, Serialize)]
pub struct DamageEffect {
    pub shaken: bool,
    pub wounds: i64,
    pub text: String,
    pub toughness: i64,
}

#[derive(Debug, Clone, Serialize)]
pub struct DamageResult {
    pub roll: ExprRoll,
    #[serde(rename = "raiseBonus")]
    pub raise_bonus: Option<DieRoll>,
    pub total: i64,
    pub effect: Option<DamageEffect>,
}

pub struct SavageRoller<'a> {
    dice: &'a Dice,
}

impl<'a> SavageRoller<'a> {
    pub fn new(dice: &'a Dice) -> Self {
        Self { dice }
    }

    pub fn trait_roll(
        &self,
        die: i64,
        modifier: i64,
        wild: bool,
        wild_die: i64,
        target: i64,
    ) -> Result<TraitResult, String> {
        let trait_roll = self.dice.exploding(die)?;
        let wild_roll = if wild {
            Some(self.dice.exploding(wild_die)?)
        } else {
            None
        };

        let trait_total = trait_roll.total + modifier;
        let best = match &wild_roll {
            Some(w) => trait_total.max(w.total + modifier),
            None => trait_total,
        };

        let mut critical = false;
        let mut extra_check = None;
        if let Some(w) = &wild_roll {
            critical = trait_roll.rolls[0] == 1 && w.rolls[0] == 1;
        } else if trait_roll.rolls[0] == 1 {
            let chk = self.dice.roll(6)?;
            extra_check = Some(chk);
            critical = chk == 1;
        }

        let success = !critical && best >= target;
        let raises = if success { (best - target) / 4 } else { 0 };
        let outcome = Self::outcome_text(critical, success, raises);

        Ok(TraitResult {
            die,
            modifier,
            target,
            r#trait: trait_roll,
            wild: wild_roll,
            extra_check,
            total: best,
            critical,
            success,
            raises,
            outcome,
        })
    }

    pub fn outcome_text(critical: bool, success: bool, raises: i64) -> String {
        if critical {
            return "Falha Crítica".to_string();
        }
        if !success {
            return "Falha".to_string();
        }
        match raises {
            0 => "Sucesso".to_string(),
            1 => "Sucesso com ampliação".to_string(),
            n => format!("Sucesso com {n} ampliações"),
        }
    }

    pub fn damage(
        &self,
        expr: &str,
        strength: Option<&str>,
        raise: bool,
        toughness: Option<i64>,
        ap: i64,
        armor: i64,
    ) -> Result<DamageResult, String> {
        let mut roll = self.dice.expression(expr, true, strength)?;
        let raise_bonus = if raise {
            let b = self.dice.exploding(6)?;
            roll.total += b.total;
            Some(b)
        } else {
            None
        };

        let total = roll.total;
        let effect = toughness.map(|t| {
            let eff_tough = t - ap.min(armor);
            Self::damage_effect(total, eff_tough)
        });

        Ok(DamageResult {
            roll,
            raise_bonus,
            total,
            effect,
        })
    }

    pub fn damage_effect(damage: i64, toughness: i64) -> DamageEffect {
        if damage < toughness {
            return DamageEffect {
                shaken: false,
                wounds: 0,
                text: "Sem efeito".to_string(),
                toughness,
            };
        }
        let wounds = (damage - toughness) / 4;
        if wounds == 0 {
            return DamageEffect {
                shaken: true,
                wounds: 0,
                text: "Abalado".to_string(),
                toughness,
            };
        }
        DamageEffect {
            shaken: true,
            wounds,
            text: if wounds == 1 {
                "1 Ferimento".to_string()
            } else {
                format!("{wounds} Ferimentos")
            },
            toughness,
        }
    }
}
